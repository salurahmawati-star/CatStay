from datetime import timedelta
import io
import bcrypt
import pytest
from PIL import Image
from fastapi.testclient import TestClient
from sqlalchemy import select,inspect
from alembic import command
from alembic.config import Config
from app.main import app,today,attempts
from app.db import *
from app.security import check_password

@pytest.fixture(autouse=True)
def setup():
    metadata.drop_all(engine)
    metadata.create_all(engine,tables=business_tables)
    # Real Alembic baseline + actual session table migration
    with engine.begin() as conn:
        conn.exec_driver_sql("DROP TABLE IF EXISTS alembic_version")
    command.upgrade(Config("alembic.ini"),"head")
    attempts.clear()
    with Session(engine) as db:
        hashed=bcrypt.hashpw(b"Password123",bcrypt.gensalt(rounds=4)).decode().replace("$2b$","$2y$",1)
        for name,role in [("Salu","customer"),("Other","customer"),("Staff","staff"),("Admin","admin")]:
            insert(db,users,name=name,email=name.lower()+"@example.com",password=hashed,role=role,phone="081234567890")
        insert(db,rooms,name="Standard Room",description="Nyaman",price_per_day=50000,capacity=1,facilities=["AC"],is_active=True)
        insert(db,rooms,name="Inactive",description="Tidak aktif",price_per_day=100,capacity=1,is_active=False)
        insert(db,services,name="Grooming",price=25000,is_active=True)
        insert(db,services,name="Inactive",price=100,is_active=False)
        insert(db,cats,user_id=1,name="Mochi",breed="Persia",age="2 tahun",gender="Betina")
        insert(db,cats,user_id=2,name="Milo",breed="Lokal",age="1 tahun",gender="Jantan")
        db.commit()
    yield

@pytest.fixture
def client():
    return TestClient(app)
def login(client,name="salu"):
    response=client.post("/api/login",json={"email":name+"@example.com","password":"Password123"})
    assert response.status_code==200,response.text
    return {"Authorization":"Bearer "+response.json()["token"]}
def get_data(r,status=200):
    assert r.status_code==status,r.text
    assert r.json()["success"] is True
    return r.json()["data"]
def booking(client,headers,**changes):
    data={"cat_id":1,"room_id":1,"check_in":str(today()),"check_out":str(today()+timedelta(days=2)),"additional_services":[1]}
    data.update(changes)
    return client.post("/api/bookings",headers=headers,json=data)
def png():
    buf=io.BytesIO()
    Image.new("RGB",(10,10)).save(buf,format="PNG")
    return buf.getvalue()

def test_alembic_baseline_preserves_data():
    assert inspect(engine).has_table("mobile_sessions")
    command.upgrade(Config("alembic.ini"),"head")
    with Session(engine) as db:
        assert db.scalar(select(func.count()).select_from(users))==4

def test_auth_register_and_login(client):
    payload={"name":"Baru","email":"baru@example.com","phone":"081234567891","password":"Password123","password_confirmation":"Password123","role":"admin"}
    result=get_data(client.post("/api/register",json=payload),201)
    assert result["role"]=="customer" and "password" not in result
    assert client.post("/api/register",json=payload).status_code==422
    assert get_data(client.get("/api/profile",headers=login(client,"baru")))["id"]==result["id"]

def test_laravel_bcrypt_and_logout(client):
    headers=login(client)
    assert get_data(client.get("/api/profile",headers=headers))["name"]=="Salu"
    assert client.post("/api/logout",headers=headers).status_code==200
    assert client.get("/api/profile",headers=headers).status_code==401

def test_password_change_invalidates_tokens(client):
    headers=login(client); second=login(client)
    data={"current_password":"Password123","password":"NewPassword123","password_confirmation":"NewPassword123"}
    assert client.put("/api/change-password",headers=headers,json=data).status_code==200
    assert client.get("/api/profile",headers=second).status_code==401
    with Session(engine) as db:
        user=one(db,select(users).where(users.c.id==1))
        assert user["password"].startswith("$2y$") and check_password("NewPassword123",user["password"])

def test_role_change_invalidates_token(client):
    headers=login(client)
    with Session(engine) as db:
        modify(db,users,1,role="staff"); db.commit()
    assert client.get("/api/profile",headers=headers).status_code==401

def test_catalog(client):
    assert len(get_data(client.get("/api/rooms")))==1
    assert client.get("/api/rooms/2").status_code==404
    assert len(get_data(client.get("/api/additional-services")))==1

def test_cats_and_access(client):
    headers=login(client)
    data={"name":"Kitty","breed":"Lokal","age":"1 tahun","gender":"Jantan","user_id":2}
    cat=get_data(client.post("/api/cats",json=data,headers=headers),201)
    assert cat["user_id"]==1
    assert client.get("/api/cats/2",headers=headers).status_code==404
    assert client.put("/api/cats/2",json=data,headers=headers).status_code==404
    assert client.delete("/api/cats/2",headers=headers).status_code==404
    assert client.get("/api/cats",headers=login(client,"staff")).status_code==403
    assert client.delete(f"/api/cats/{cat['id']}",headers=headers).status_code==200

def test_estimate_and_price_manipulation(client):
    headers=login(client)
    payload={"cat_id":1,"room_id":1,"check_in":str(today()),"check_out":str(today()+timedelta(days=2)),"additional_services":[1],"total_price":1}
    estimate=get_data(client.post("/api/bookings/estimate",headers=headers,json=payload))
    assert estimate["total_price"]==125000
    b=get_data(client.post("/api/bookings",headers=headers,json=payload),201)
    assert b["total_price"]==125000 and b["additional_services"][0]["pivot"]["price"]==25000
    assert client.delete("/api/cats/1",headers=headers).status_code==409

@pytest.mark.parametrize("change",[
    {"cat_id":2},{"room_id":2},{"additional_services":[2]},{"additional_services":[1,1]},
    {"check_in":"2000-01-01"},{"check_out":"2000-01-01"},
])
def test_booking_validation(client,change):
    assert booking(client,login(client),**change).status_code==422

def test_capacity_overlap_cancel(client):
    a=login(client); b=login(client,"other")
    first=get_data(booking(client,a),201)
    assert booking(client,a).status_code==422
    assert booking(client,b,cat_id=2).status_code==422
    assert client.get(f"/api/bookings/{first['id']}",headers=b).status_code==404
    assert client.put(f"/api/bookings/{first['id']}/cancel",headers=b).status_code==404
    assert client.put(f"/api/bookings/{first['id']}/cancel",headers=a).status_code==200
    assert booking(client,b,cat_id=2).status_code==201

def test_payment_upload_permissions_and_rejection(client):
    a=login(client); staff=login(client,"staff"); other=login(client,"other")
    b=get_data(booking(client,a),201); path=f"/api/bookings/{b['id']}/payment"
    p=get_data(client.post(path,headers=a,json={"payment_method":"bank_transfer","amount":1}),201)
    assert p["amount"]==b["total_price"]
    assert client.post(path,headers=a,json={"payment_method":"cash"}).status_code==409
    assert client.put(path+"/verify",headers=staff,json={"status":"verified"}).status_code==409
    assert client.put(path+"/verify",headers=a,json={"status":"verified"}).status_code==403
    assert client.post(path+"/proof",headers=a,files={"file":("bad.png",b"not image","image/png")}).status_code==422
    assert client.post(path+"/proof",headers=other,files={"file":("proof.png",png(),"image/png")}).status_code==404
    get_data(client.post(path+"/proof",headers=a,files={"file":("proof.png",png(),"image/png")}))
    assert client.get(path+"/proof",headers=staff).status_code==200
    assert client.get(path+"/proof",headers=other).status_code==404
    assert client.put(path+"/verify",headers=staff,json={"status":"rejected","notes":"Tidak cocok"}).status_code==200
    assert client.post(path,headers=a,json={"payment_method":"cash"}).status_code==200
    assert client.get(path+"/proof",headers=a).status_code==404

def test_full_staff_workflow_and_notifications(client):
    a=login(client); staff=login(client,"staff")
    b=get_data(booking(client,a),201); path=f"/api/bookings/{b['id']}"
    assert client.post(path+"/payment",headers=a,json={"payment_method":"cash"}).status_code==201
    assert client.put(path+"/cancel",headers=a).status_code==409
    result=get_data(client.put(path+"/payment/verify",headers=staff,json={"status":"verified"}))
    assert result["booking_status"]=="confirmed"
    assert client.put(f"/api/staff/bookings/{b['id']}/check-in",headers=staff).status_code==200
    report={"report_date":str(today()),"health":"Sehat","food":"Baik","drink":"Baik","activity":"Aktif","cleanliness":"Bersih"}
    r=get_data(client.post(path+"/reports",headers=staff,json=report),201)
    assert client.post(path+"/reports",headers=staff,json=report).status_code==409
    assert client.post(path+"/reports",headers=a,json=report).status_code==403
    assert get_data(client.get(path+"/reports",headers=a))[0]["id"]==r["id"]
    assert client.put(f"/api/staff/bookings/{b['id']}/check-out",headers=staff).status_code==200
    assert get_data(client.get(path,headers=a))["status"]=="completed"
    count=get_data(client.get("/api/notifications/unread-count",headers=a))["unread_count"]
    assert count>=5
    assert get_data(client.put("/api/notifications/read-all",headers=a))["updated_count"]==count
    assert get_data(client.get("/api/notifications/unread-count",headers=a))["unread_count"]==0

def test_private_cat_photo(client):
    a=login(client); other=login(client,"other")
    response=client.post("/api/cats/1/photo",headers=a,files={"file":("cat.png",png(),"image/png")})
    assert response.status_code==200,response.text
    assert client.get("/api/cats/1/photo",headers=a).content==png()
    assert client.get("/api/cats/1/photo",headers=other).status_code==404
    assert client.get("/api/cats/1/photo").status_code==401

def test_profile_update(client):
    a=login(client)
    payload={"name":"Salu Baru","email":"salu@example.com","phone":"081234567899","address":"Bekasi"}
    assert get_data(client.put("/api/profile",headers=a,json=payload))["name"]=="Salu Baru"
    payload["email"]="other@example.com"
    assert client.put("/api/profile",headers=a,json=payload).status_code==422
