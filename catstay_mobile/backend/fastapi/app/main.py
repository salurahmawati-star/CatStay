"""CatStay REST API: business logic in Python; Filament shares MariaDB."""
from datetime import date, datetime, timedelta
from collections import defaultdict, deque
from zoneinfo import ZoneInfo
from threading import Lock
from time import monotonic
from uuid import uuid4
import os
import logging

from fastapi import FastAPI, Depends, Request, Response, HTTPException
from fastapi.encoders import jsonable_encoder
from fastapi.exceptions import RequestValidationError
from fastapi.responses import JSONResponse
from sqlalchemy import select, func, inspect, text
from sqlalchemy.exc import IntegrityError, SQLAlchemyError
from .db import *
from . import schemas as S
from .security import (fail, current_user, customer, officer, validate_password, check_password,
                       hash_password, create_token, DUMMY_HASH)
app=FastAPI(title="CatStay REST API",version="2.0.0",
            description="API mobile Flutter, FastAPI, JWT, SQLAlchemy dan Alembic. Panel admin Laravel Filament.")
def ok(message, data=None, **extra):
    payload={"success":True,"message":message,**extra}
    if data is not None:
        payload["data"]=data
    return payload

@app.exception_handler(HTTPException)
async def http_error(request, exc):
    body=exc.detail if isinstance(exc.detail,dict) else {"success":False,"message":str(exc.detail)}
    return JSONResponse(body,status_code=exc.status_code,headers=exc.headers)

@app.exception_handler(RequestValidationError)
async def validation_error(request,exc):
    errors={}
    for error in exc.errors():
        field=".".join(str(x) for x in error["loc"] if x!="body")
        errors.setdefault(field,[]).append(error["msg"])
    return JSONResponse({"success":False,"message":"Data yang diberikan tidak valid.","errors":errors},status_code=422)

@app.exception_handler(IntegrityError)
async def integrity_error(request,exc):
    return JSONResponse({"success":False,"message":"Data bertentangan dengan data yang sudah ada."},status_code=409)

@app.exception_handler(SQLAlchemyError)
async def db_error(request,exc):
    logging.error("Database request failed: %s", type(exc).__name__)
    return JSONResponse({"success":False,"message":"Database tidak dapat memproses permintaan."},status_code=503)

def today():
    return datetime.now(ZoneInfo(os.getenv("APP_TIMEZONE","Asia/Jakarta"))).date()
def required(db, query, message="Data tidak ditemukan."):
    data=one(db,query)
    if data is None:
        fail(404,message)
    return data

def commit(db, message, data=None, **kw):
    db.commit()
    return ok(message,data,**kw)

# Single-process development rate limiter; no shared memory between workers.
attempts={}
limit_lock=Lock()
def auth_limit(request: Request):
    key=request.client.host if request.client else "unknown"
    with limit_lock:
        cutoff=monotonic()-60
        for k in list(attempts):
            if not attempts[k] or attempts[k][-1]<cutoff:
                del attempts[k]
        q=attempts.setdefault(key,deque())
        while q and q[0]<cutoff:
            q.popleft()
        if len(q)>=10:
            fail(429,"Terlalu banyak percobaan. Coba lagi dalam satu menit.")
        q.append(monotonic())

@app.get("/",tags=["System"])
def root():
    return {"success":True,"service":"CatStay FastAPI","version":"2.0.0","documentation":"/docs"}
@app.get("/health",tags=["System"])
@app.get("/health/services",tags=["System"])
def health(db=Depends(get_db)):
    db.execute(select(1))
    db.execute(select(sessions.c.jti).limit(1))
    return {"success":True,"service":"CatStay FastAPI","status":"healthy","services":{"fastapi":"healthy","mariadb":"healthy"}}

@app.post("/api/register",status_code=201,tags=["Authentication"],dependencies=[Depends(auth_limit)])
def register(data:S.Register,db=Depends(get_db)):
    validate_password(data.password,data.password_confirmation)
    if one(db,select(users.c.id).where(func.lower(users.c.email)==data.email.lower())):
        fail(422,"Email sudah digunakan.",{"email":["Email sudah digunakan."]})
    user=insert(db,users,name=data.name,email=data.email.lower(),phone=data.phone,password=hash_password(data.password),role="customer")
    return commit(db,"Registrasi berhasil.",public_user(user))

@app.post("/api/login",tags=["Authentication"],dependencies=[Depends(auth_limit)])
def login(data:S.Login,db=Depends(get_db)):
    user=one(db,select(users).where(func.lower(users.c.email)==data.email.lower()))
    valid=check_password(data.password,user["password"] if user else DUMMY_HASH)
    if not user or not valid:
        fail(401,"Email atau kata sandi salah.")
    token=create_token(db,user)
    return commit(db,"Login berhasil.",public_user(user),token=token,token_type="Bearer")

@app.post("/api/logout",tags=["Authentication"])
def logout(user=Depends(current_user),db=Depends(get_db)):
    db.execute(sessions.delete().where(sessions.c.jti==user["_jti"]))
    return commit(db,"Logout berhasil.")

@app.get("/api/profile",tags=["Profile"])
def profile(user=Depends(current_user)):
    return ok("Data profil berhasil diambil.",public_user(user))

@app.put("/api/profile",tags=["Profile"])
def update_profile(data:S.Profile,user=Depends(current_user),db=Depends(get_db)):
    if one(db,select(users.c.id).where(func.lower(users.c.email)==data.email.lower(),users.c.id!=user["id"])):
        fail(422,"Email sudah digunakan.",{"email":["Email sudah digunakan."]})
    values=data.model_dump()
    values["email"]=data.email.lower()
    if user["email"]!=values["email"]:
        values["email_verified_at"]=None
    return commit(db,"Profil berhasil diperbarui.",public_user(modify(db,users,user["id"],**values)))

@app.put("/api/change-password",tags=["Profile"])
def change_password(data:S.PasswordChange,user=Depends(current_user),db=Depends(get_db)):
    validate_password(data.password,data.password_confirmation)
    locked=required(db,select(users).where(users.c.id==user["id"]).with_for_update())
    if not check_password(data.current_password,locked["password"]):
        fail(422,"Kata sandi lama tidak sesuai.")
    if check_password(data.password,locked["password"]):
        fail(422,"Kata sandi baru harus berbeda.")
    modify(db,users,user["id"],password=hash_password(data.password))
    db.execute(sessions.delete().where(sessions.c.user_id==user["id"]))
    # Revoke pre-migration Sanctum tokens if the legacy framework table is present.
    if inspect(db.connection()).has_table("personal_access_tokens"):
        db.execute(text("DELETE FROM personal_access_tokens WHERE tokenable_id=:uid AND tokenable_type=:kind"),
                   {"uid":user["id"],"kind":r"App\Models\User"})
    return commit(db,"Kata sandi berhasil diubah. Silakan login kembali.")

@app.get("/api/rooms",tags=["Rooms"])
def list_rooms(db=Depends(get_db)):
    return ok("Data kamar berhasil diambil.",many(db,select(rooms).where(rooms.c.is_active==True).order_by(rooms.c.price_per_day)))
@app.get("/api/rooms/{id}",tags=["Rooms"])
def room_detail(id:int,db=Depends(get_db)):
    return ok("Detail kamar berhasil diambil.",required(db,select(rooms).where(rooms.c.id==id,rooms.c.is_active==True),"Kamar tidak ditemukan."))
@app.get("/api/additional-services",tags=["Additional Services"])
def list_services(db=Depends(get_db)):
    return ok("Data layanan berhasil diambil.",many(db,select(services).where(services.c.is_active==True).order_by(services.c.price)))
@app.get("/api/additional-services/{id}",tags=["Additional Services"])
def service_detail(id:int,db=Depends(get_db)):
    return ok("Detail layanan berhasil diambil.",required(db,select(services).where(services.c.id==id,services.c.is_active==True),"Layanan tidak ditemukan."))

def cat_row(db,id,user,lock=False):
    q=select(cats).where(cats.c.id==id,cats.c.user_id==user["id"])
    return required(db,q.with_for_update() if lock else q,"Data kucing tidak ditemukan.")
@app.get("/api/cats",tags=["Cats"])
def list_cats(user=Depends(customer),db=Depends(get_db)):
    return ok("Data kucing berhasil diambil.",many(db,select(cats).where(cats.c.user_id==user["id"]).order_by(cats.c.id.desc())))
@app.post("/api/cats",status_code=201,tags=["Cats"])
def create_cat(data:S.Cat,user=Depends(customer),db=Depends(get_db)):
    row=insert(db,cats,user_id=user["id"],**data.model_dump())
    return commit(db,"Data kucing berhasil ditambahkan.",row)
@app.get("/api/cats/{id}",tags=["Cats"])
def cat_detail(id:int,user=Depends(customer),db=Depends(get_db)):
    return ok("Detail kucing berhasil diambil.",cat_row(db,id,user))
@app.put("/api/cats/{id}",tags=["Cats"])
def edit_cat(id:int,data:S.Cat,user=Depends(customer),db=Depends(get_db)):
    cat_row(db,id,user,True)
    return commit(db,"Data kucing berhasil diperbarui.",modify(db,cats,id,**data.model_dump()))
@app.delete("/api/cats/{id}",tags=["Cats"])
def delete_cat(id:int,user=Depends(customer),db=Depends(get_db)):
    cat_row(db,id,user,True)
    if one(db,select(bookings.c.id).where(bookings.c.cat_id==id).with_for_update()):
        fail(409,"Data kucing masih terhubung dengan pemesanan.")
    db.execute(cats.delete().where(cats.c.id==id))
    return commit(db,"Data kucing berhasil dihapus.")

def booking_row(db,id,user,lock=False,shared=False):
    q=select(bookings).where(bookings.c.id==id)
    if not shared or user["role"] not in ("admin","staff"):
        q=q.where(bookings.c.user_id==user["id"])
    return required(db,q.with_for_update() if lock else q,"Pemesanan tidak ditemukan.")
def payment_row(db,booking_id,lock=False,required_payment=True):
    q=select(payments).where(payments.c.booking_id==booking_id)
    if lock:
        q=q.with_for_update()
    row=one(db,q)
    if required_payment and not row:
        fail(404,"Pembayaran tidak ditemukan.")
    return row
def notify(db,booking,title,message,kind):
    insert(db,notifications,user_id=booking["user_id"],booking_id=booking["id"],title=title,message=message,type=kind,is_read=False)
def full_booking(db,b,detail=False,include_user=False):
    result=dict(b)
    result["cat"]=one(db,select(cats).where(cats.c.id==b["cat_id"]))
    result["room"]=one(db,select(rooms).where(rooms.c.id==b["room_id"]))
    result["payment"]=payment_row(db,b["id"],required_payment=False)
    result["additional_services"]=[]
    for pivot in many(db,select(booking_services).where(booking_services.c.booking_id==b["id"])):
        service=required(db,select(services).where(services.c.id==pivot["additional_service_id"]))
        service["pivot"]={k:v for k,v in pivot.items() if k!="id"}
        result["additional_services"].append(service)
    if detail:
        result["daily_reports"]=many(db,select(reports).where(reports.c.booking_id==b["id"]).order_by(reports.c.report_date.desc()))
    if include_user:
        result["user"]=public_user(required(db,select(users).where(users.c.id==b["user_id"])))
    return result
ACTIVE=("pending","confirmed","checked_in")
def calculate(db,user,data):
    if data.check_in<today() or not 1<=(data.check_out-data.check_in).days<=365:
        fail(422,"Tanggal penitipan tidak valid. Durasi 1 sampai 365 hari, tidak boleh tanggal lampau.")
    # Lock cat then room, then existing reservations; MariaDB serializes concurrent booking writes.
    c=one(db,select(cats).where(cats.c.id==data.cat_id,cats.c.user_id==user["id"]).with_for_update())
    if not c:
        fail(422,"Data kucing tidak ditemukan.")
    r=one(db,select(rooms).where(rooms.c.id==data.room_id,rooms.c.is_active==True).with_for_update())
    if not r:
        fail(422,"Kamar tidak tersedia.")
    overlap=(bookings.c.status.in_(ACTIVE),bookings.c.check_in<data.check_out,bookings.c.check_out>data.check_in)
    if one(db,select(bookings.c.id).where(bookings.c.cat_id==c["id"],*overlap).with_for_update()):
        fail(422,"Kucing sudah memiliki pemesanan pada tanggal tersebut.")
    existing=many(db,select(bookings.c.check_in,bookings.c.check_out).where(bookings.c.room_id==r["id"],*overlap).with_for_update())
    duration=(data.check_out-data.check_in).days
    for offset in range(duration):
        day=data.check_in+timedelta(days=offset)
        if sum(x["check_in"]<=day<x["check_out"] for x in existing)>=r["capacity"]:
            fail(422,f"Kamar penuh pada tanggal {day:%d/%m/%Y}.")
    ids=data.additional_services or []
    if len(set(ids))!=len(ids):
        fail(422,"Layanan tambahan tidak boleh duplikat.")
    selected=many(db,select(services).where(services.c.id.in_(ids),services.c.is_active==True).order_by(services.c.id).with_for_update())
    if len(selected)!=len(ids):
        fail(422,"Terdapat layanan tambahan yang tidak tersedia.")
    room_total=r["price_per_day"]*duration
    additional_total=sum(x["price"] for x in selected)
    return {"cat":c,"room":r,"check_in":data.check_in,"check_out":data.check_out,"duration":duration,
            "room_price":r["price_per_day"],"room_total":room_total,"additional_services":selected,
            "additional_total":additional_total,"total_price":room_total+additional_total}

@app.get("/api/bookings",tags=["Bookings"])
def list_bookings(user=Depends(customer),db=Depends(get_db)):
    rows=many(db,select(bookings).where(bookings.c.user_id==user["id"]).order_by(bookings.c.id.desc()))
    return ok("Data pemesanan berhasil diambil.",[full_booking(db,b) for b in rows])
@app.post("/api/bookings/estimate",tags=["Bookings"])
def estimate(data:S.Booking,user=Depends(customer),db=Depends(get_db)):
    return ok("Estimasi biaya berhasil dihitung.",calculate(db,user,data))
@app.post("/api/bookings",status_code=201,tags=["Bookings"])
def create_booking(data:S.Booking,user=Depends(customer),db=Depends(get_db)):
    calc=calculate(db,user,data)
    values={k:calc[k] for k in ("check_in","check_out","duration","room_price","room_total","additional_total","total_price")}
    b=insert(db,bookings,user_id=user["id"],cat_id=data.cat_id,room_id=data.room_id,booking_code="CS-"+uuid4().hex.upper(),
            notes=data.notes,status="pending",**values)
    for service in calc["additional_services"]:
        insert(db,booking_services,booking_id=b["id"],additional_service_id=service["id"],price=service["price"],quantity=1,subtotal=service["price"])
    notify(db,b,"Pesanan Berhasil Dibuat",f"Pemesanan {b['booking_code']} berhasil dibuat.","booking")
    return commit(db,"Pemesanan berhasil dibuat.",full_booking(db,b))
@app.get("/api/bookings/{id}",tags=["Bookings"])
def booking_detail(id:int,user=Depends(customer),db=Depends(get_db)):
    return ok("Detail pemesanan berhasil diambil.",full_booking(db,booking_row(db,id,user),True))
@app.put("/api/bookings/{id}/cancel",tags=["Bookings"])
def cancel_booking(id:int,user=Depends(customer),db=Depends(get_db)):
    b=booking_row(db,id,user,True)
    if b["status"]!="pending":
        fail(409,"Pemesanan tidak dapat dibatalkan.")
    p=payment_row(db,id,True,False)
    if p and p["status"] in ("pending","verified"):
        fail(409,"Pemesanan memiliki pembayaran aktif.")
    b=modify(db,bookings,id,status="cancelled")
    notify(db,b,"Pesanan Dibatalkan",f"Pemesanan {b['booking_code']} telah dibatalkan.","booking")
    return commit(db,"Pemesanan berhasil dibatalkan.",b)

@app.get("/api/bookings/{id}/payment",tags=["Payments"])
def payment_detail(id:int,user=Depends(customer),db=Depends(get_db)):
    booking_row(db,id,user)
    return ok("Detail pembayaran berhasil diambil.",payment_row(db,id))
@app.post("/api/bookings/{id}/payment",status_code=201,tags=["Payments"])
def create_payment(id:int,data:S.Payment,response:Response,user=Depends(customer),db=Depends(get_db)):
    b=booking_row(db,id,user,True)
    if b["status"]!="pending":
        fail(409,"Pemesanan tidak dapat dibayar.")
    p=payment_row(db,id,True,False)
    if p and p["status"]!="rejected":
        fail(409,"Pembayaran sudah tersedia.")
    values=dict(payment_method=data.payment_method,amount=b["total_price"],status="pending",payment_proof=None,paid_at=None,verified_at=None,notes=None)
    old_path=p["payment_proof"] if p else None
    if p:
        p=modify(db,payments,p["id"],**values)
        response.status_code=200
    else:
        p=insert(db,payments,booking_id=id,**values)
    notify(db,b,"Pembayaran Dibuat",f"Pembayaran untuk pesanan {b['booking_code']} sedang menunggu proses pembayaran.","payment")
    result=commit(db,"Pembayaran berhasil dibuat.",p)
    if old_path:
        from .files import delete_file
        delete_file(old_path)
    return result

@app.get("/api/notifications",tags=["Notifications"])
def list_notifications(user=Depends(current_user),db=Depends(get_db)):
    return ok("Daftar notifikasi berhasil diambil.",many(db,select(notifications).where(notifications.c.user_id==user["id"]).order_by(notifications.c.id.desc())))
@app.get("/api/notifications/unread-count",tags=["Notifications"])
def unread_count(user=Depends(current_user),db=Depends(get_db)):
    count=db.scalar(select(func.count()).select_from(notifications).where(notifications.c.user_id==user["id"],notifications.c.is_read==False))
    return ok("Jumlah notifikasi berhasil diambil.",{"unread_count":count})
@app.put("/api/notifications/read-all",tags=["Notifications"])
def read_all(user=Depends(current_user),db=Depends(get_db)):
    result=db.execute(notifications.update().where(notifications.c.user_id==user["id"],notifications.c.is_read==False).values(is_read=True,read_at=now()))
    return commit(db,"Seluruh notifikasi telah dibaca.",{"updated_count":result.rowcount})
def notification_row(db,id,user,lock=False):
    q=select(notifications).where(notifications.c.id==id,notifications.c.user_id==user["id"])
    return required(db,q.with_for_update() if lock else q,"Notifikasi tidak ditemukan.")
@app.get("/api/notifications/{id}",tags=["Notifications"])
def notification_detail(id:int,user=Depends(current_user),db=Depends(get_db)):
    return ok("Detail notifikasi berhasil diambil.",notification_row(db,id,user))
@app.put("/api/notifications/{id}/read",tags=["Notifications"])
def read_notification(id:int,user=Depends(current_user),db=Depends(get_db)):
    n=notification_row(db,id,user,True)
    if not n["is_read"]:
        n=modify(db,notifications,id,is_read=True,read_at=now())
    return commit(db,"Notifikasi telah dibaca.",n)
def report_row(db,id,report_id,lock=False):
    q=select(reports).where(reports.c.id==report_id,reports.c.booking_id==id)
    return required(db,q.with_for_update() if lock else q,"Laporan tidak ditemukan.")
@app.get("/api/bookings/{id}/reports",tags=["Daily Reports"])
def list_reports(id:int,user=Depends(current_user),db=Depends(get_db)):
    booking_row(db,id,user,shared=True)
    return ok("Daftar laporan berhasil diambil.",many(db,select(reports).where(reports.c.booking_id==id).order_by(reports.c.report_date.desc())))
@app.get("/api/bookings/{id}/reports/{report_id}",tags=["Daily Reports"])
def report_detail(id:int,report_id:int,user=Depends(current_user),db=Depends(get_db)):
    booking_row(db,id,user,shared=True)
    return ok("Detail laporan berhasil diambil.",report_row(db,id,report_id))

# Upload/download storage private yang digunakan bersama Filament.
from fastapi import File, UploadFile
from .files import save_file,show_file,delete_file,resolve_path

def replace_file(db,tbl,row,column,file,directory,max_mb=5,pdf=False):
    path=save_file(file,directory,max_mb,pdf)
    try:
        updated=modify(db,tbl,row["id"],**{column:path})
        db.commit()
    except Exception:
        db.rollback()
        delete_file(path)
        raise
    if row.get(column) and row[column]!=path:
        delete_file(row[column])
    return updated

@app.post("/api/profile/photo",tags=["Profile"])
def upload_profile(file:UploadFile=File(...),user=Depends(current_user),db=Depends(get_db)):
    row=required(db,select(users).where(users.c.id==user["id"]).with_for_update())
    return ok("File berhasil diunggah.",public_user(replace_file(db,users,row,"photo",file,"profiles",2)))
@app.get("/api/profile/photo",tags=["Profile"])
def profile_photo(user=Depends(current_user)):
    return show_file(user["photo"])
@app.post("/api/cats/{id}/photo",tags=["Cats"])
def upload_cat(id:int,file:UploadFile=File(...),user=Depends(customer),db=Depends(get_db)):
    return ok("File berhasil diunggah.",replace_file(db,cats,cat_row(db,id,user,True),"photo",file,"cats"))
@app.get("/api/cats/{id}/photo",tags=["Cats"])
def cat_photo(id:int,user=Depends(customer),db=Depends(get_db)):
    return show_file(cat_row(db,id,user)["photo"])
@app.post("/api/bookings/{id}/payment/proof",tags=["Payments"])
def upload_proof(id:int,file:UploadFile=File(...),user=Depends(customer),db=Depends(get_db)):
    b=booking_row(db,id,user,True)
    p=payment_row(db,id,True)
    if b["status"]!="pending" or p["status"]!="pending":
        fail(409,"Bukti pembayaran tidak dapat diubah.")
    if p["payment_method"]=="cash":
        fail(409,"Pembayaran tunai tidak memerlukan bukti transfer.")
    return ok("Bukti pembayaran berhasil diunggah.",replace_file(db,payments,p,"payment_proof",file,"payment_proofs",5,True))
@app.get("/api/bookings/{id}/payment/proof",tags=["Payments"])
def payment_proof(id:int,user=Depends(current_user),db=Depends(get_db)):
    booking_row(db,id,user,shared=True)
    return show_file(payment_row(db,id)["payment_proof"])
@app.get("/api/bookings/{id}/reports/{report_id}/photo",tags=["Daily Reports"])
def report_photo(id:int,report_id:int,user=Depends(current_user),db=Depends(get_db)):
    booking_row(db,id,user,shared=True)
    return show_file(report_row(db,id,report_id)["photo"])

# Endpoint petugas untuk pengujian Swagger. Filament tetap mengelola data yang sama.
@app.put("/api/bookings/{id}/payment/verify",tags=["Staff"])
def verify_payment(id:int,data:S.Verify,user=Depends(officer),db=Depends(get_db)):
    b=booking_row(db,id,user,True,True)
    p=payment_row(db,id,True)
    if b["status"]!="pending" or p["status"]!="pending":
        fail(409,"Pembayaran tidak dapat diverifikasi.")
    if data.status=="verified":
        path=resolve_path(p["payment_proof"])
        if p["payment_method"]!="cash" and (not path or not path.is_file()):
            fail(409,"Bukti pembayaran belum tersedia.")
        p=modify(db,payments,p["id"],status="verified",paid_at=p["paid_at"] or now(),verified_at=now(),notes=data.notes)
        b=modify(db,bookings,id,status="confirmed")
        title="Pembayaran Berhasil"
        message=f"Pembayaran untuk pesanan {b['booking_code']} telah diverifikasi."
    else:
        if not data.notes or not data.notes.strip():
            fail(422,"Alasan penolakan wajib diisi.")
        p=modify(db,payments,p["id"],status="rejected",paid_at=None,verified_at=None,notes=data.notes)
        title="Pembayaran Ditolak"
        message=f"Pembayaran untuk pesanan {b['booking_code']} ditolak."
    notify(db,b,title,message,"payment")
    return commit(db,message,{"payment":p,"booking_status":b["status"]})

@app.get("/api/staff/bookings",tags=["Staff"])
def staff_bookings(status:str|None=None,page:int=1,user=Depends(officer),db=Depends(get_db)):
    q=select(bookings)
    if status:
        if status not in (*ACTIVE,"completed","cancelled"):
            fail(422,"Status tidak valid.")
        q=q.where(bookings.c.status==status)
    page=max(1,page)
    total=db.scalar(select(func.count()).select_from(q.subquery()))
    rows=many(db,q.order_by(bookings.c.id.desc()).offset((page-1)*20).limit(20))
    return ok("Daftar pemesanan berhasil diambil.",{"data":[full_booking(db,b,include_user=True) for b in rows],"current_page":page,"per_page":20,"total":total,"last_page":max(1,(total+19)//20)})
@app.get("/api/staff/bookings/{id}",tags=["Staff"])
def staff_booking(id:int,user=Depends(officer),db=Depends(get_db)):
    return ok("Detail pemesanan berhasil diambil.",full_booking(db,booking_row(db,id,user,shared=True),True,True))
@app.put("/api/staff/bookings/{id}/check-in",tags=["Staff"])
def check_in(id:int,user=Depends(officer),db=Depends(get_db)):
    b=booking_row(db,id,user,True,True)
    if b["status"]!="confirmed":
        fail(409,"Hanya pemesanan terkonfirmasi yang dapat melakukan check-in.")
    p=payment_row(db,id,True,False)
    if not p or p["status"]!="verified":
        fail(409,"Pembayaran belum diverifikasi.")
    if not b["check_in"]<=today()<b["check_out"]:
        fail(409,"Tanggal check-in berada di luar jadwal penitipan.")
    b=modify(db,bookings,id,status="checked_in")
    c=required(db,select(cats).where(cats.c.id==b["cat_id"]))
    notify(db,b,"Check-in Berhasil",f"{c['name']} telah masuk ke penitipan CatStay.","booking")
    return commit(db,"Check-in berhasil dilakukan.",b)
@app.put("/api/staff/bookings/{id}/check-out",tags=["Staff"])
def check_out(id:int,user=Depends(officer),db=Depends(get_db)):
    b=booking_row(db,id,user,True,True)
    if b["status"]!="checked_in":
        fail(409,"Kucing belum melakukan check-in.")
    b=modify(db,bookings,id,status="completed")
    notify(db,b,"Penitipan Selesai","Penitipan telah selesai. Terima kasih telah menggunakan CatStay.","booking")
    return commit(db,"Check-out berhasil dilakukan.",b)

def report_validation(db,b,data,exclude=None):
    if b["status"]!="checked_in":
        fail(409,"Kucing belum atau tidak sedang menjalani penitipan.")
    if data.report_date>today() or not b["check_in"]<=data.report_date<=b["check_out"]:
        fail(422,"Tanggal laporan harus berada dalam periode penitipan dan tidak di masa depan.")
    q=select(reports.c.id).where(reports.c.booking_id==b["id"],reports.c.report_date==data.report_date)
    if exclude is not None:
        q=q.where(reports.c.id!=exclude)
    if one(db,q.with_for_update()):
        fail(409,"Laporan pada tanggal tersebut sudah tersedia.")
@app.post("/api/bookings/{id}/reports",status_code=201,tags=["Staff"])
def create_report(id:int,data:S.Report,user=Depends(officer),db=Depends(get_db)):
    b=booking_row(db,id,user,True,True)
    report_validation(db,b,data)
    r=insert(db,reports,booking_id=id,**data.model_dump())
    notify(db,b,"Laporan Harian Tersedia","Laporan kondisi harian kucing sudah tersedia.","daily_report")
    return commit(db,"Laporan harian berhasil dibuat.",r)
@app.put("/api/bookings/{id}/reports/{report_id}",tags=["Staff"])
def edit_report(id:int,report_id:int,data:S.Report,user=Depends(officer),db=Depends(get_db)):
    b=booking_row(db,id,user,True,True)
    report_row(db,id,report_id,True)
    report_validation(db,b,data,report_id)
    return commit(db,"Laporan harian berhasil diperbarui.",modify(db,reports,report_id,**data.model_dump()))
@app.post("/api/bookings/{id}/reports/{report_id}/photo",tags=["Staff"])
def upload_report(id:int,report_id:int,file:UploadFile=File(...),user=Depends(officer),db=Depends(get_db)):
    booking_row(db,id,user,True,True)
    return ok("File berhasil diunggah.",replace_file(db,reports,report_row(db,id,report_id,True),"photo",file,"daily_reports"))
@app.delete("/api/bookings/{id}/reports/{report_id}",tags=["Staff"])
def delete_report(id:int,report_id:int,user=Depends(officer),db=Depends(get_db)):
    if user["role"]!="admin":
        fail(403,"Hanya admin yang dapat menghapus laporan.")
    booking_row(db,id,user,True,True)
    r=report_row(db,id,report_id,True)
    db.execute(reports.delete().where(reports.c.id==report_id))
    result=commit(db,"Laporan harian berhasil dihapus.")
    delete_file(r["photo"])
    return result
