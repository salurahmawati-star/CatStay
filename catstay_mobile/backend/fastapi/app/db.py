"""SQLAlchemy mapping kompatibel dengan tabel CatStay Laravel."""
import os
from datetime import datetime, timezone
from sqlalchemy import (MetaData, Table, Column, BigInteger, Integer, String, Text,
                        Boolean, Date, DateTime, JSON, ForeignKey, UniqueConstraint,
                        create_engine, event, func, select)
from sqlalchemy.dialects.mysql import BIGINT, INTEGER
from sqlalchemy.engine import URL
from sqlalchemy.orm import Session

metadata = MetaData()
big = BigInteger().with_variant(Integer(), "sqlite").with_variant(BIGINT(unsigned=True), "mysql")
uint = Integer().with_variant(INTEGER(unsigned=True), "mysql")
def now():
    return datetime.now(timezone.utc).replace(tzinfo=None)
def pk():
    return Column("id", big, primary_key=True, autoincrement=True)
def fk(name, table, *, nullable=False, ondelete="RESTRICT", unique=False):
    return Column(name, big, ForeignKey(f"{table}.id", ondelete=ondelete),
                  nullable=nullable, unique=unique, index=not unique)
def timestamps():
    return [Column("created_at", DateTime, nullable=True, default=now),
            Column("updated_at", DateTime, nullable=True, default=now, onupdate=now)]
def table(name, *cols):
    return Table(name, metadata, *cols)
def s(name, n=255, nullable=False, **options):
    return Column(name, String(n), nullable=nullable, **options)
def t(name, nullable=True):
    return Column(name, Text, nullable=nullable)
def number(name, big_size=False, **kw):
    return Column(name, big if big_size else uint, nullable=False, **kw)

users = table("users", pk(), s("name"), s("email", unique=True),
    Column("email_verified_at", DateTime), s("password"), s("remember_token", 100, True),
    s("phone", 20, True), t("address"), s("photo", nullable=True),
    s("role", server_default="customer"), *timestamps())
cats = table("cats", pk(), fk("user_id", "users", ondelete="CASCADE"),
    s("name"), s("breed"), s("age"), s("gender"), t("notes"), s("photo", nullable=True), *timestamps())
rooms = table("rooms", pk(), s("name"), t("description", False),
    number("price_per_day"), number("capacity"), Column("facilities", JSON), s("photo", nullable=True),
    Column("is_active", Boolean, nullable=False, server_default="1"), *timestamps())
services = table("additional_services", pk(), s("name"), t("description"), number("price"),
    Column("is_active", Boolean, nullable=False, server_default="1"), *timestamps())
bookings = table("bookings", pk(), s("booking_code", unique=True), fk("user_id", "users"),
    fk("cat_id", "cats"), fk("room_id", "rooms"),
    Column("check_in", Date, nullable=False), Column("check_out", Date, nullable=False), number("duration"),
    number("room_price"), number("room_total", True), number("additional_total", True, server_default="0"),
    number("total_price", True), t("notes"), s("status", server_default="pending"), *timestamps())
booking_services = table("booking_services", pk(), fk("booking_id","bookings",ondelete="CASCADE"),
    fk("additional_service_id","additional_services"), number("price"),
    number("quantity", server_default="1"), number("subtotal",True), *timestamps(),
    UniqueConstraint("booking_id","additional_service_id"))
payments = table("payments", pk(), fk("booking_id","bookings",unique=True),
    s("payment_method"), number("amount",True), s("payment_proof",nullable=True),
    s("status",server_default="pending"), Column("paid_at",DateTime), Column("verified_at",DateTime),
    t("notes"), *timestamps())
reports = table("daily_reports", pk(), fk("booking_id","bookings"), Column("report_date",Date,nullable=False),
    s("health"), s("food"), s("drink"), s("activity"), s("cleanliness"), t("notes"),
    s("photo",nullable=True), *timestamps(), UniqueConstraint("booking_id","report_date"))
notifications = table("notifications", pk(), fk("user_id","users",ondelete="CASCADE"),
    fk("booking_id","bookings",nullable=True,ondelete="SET NULL"), s("title"), t("message",False),
    s("type",server_default="general"), Column("is_read",Boolean,nullable=False,server_default="0"),
    Column("read_at",DateTime), *timestamps())
sessions = table("mobile_sessions", Column("jti",String(64),primary_key=True),
    fk("user_id","users",ondelete="CASCADE"), s("credential_fingerprint",64),
    Column("expires_at",DateTime,nullable=False,index=True), Column("created_at",DateTime,nullable=False,default=now))
business_tables = [users,cats,rooms,services,bookings,booking_services,payments,reports,notifications]

def database_url():
    if os.getenv("DATABASE_URL"):
        return os.environ["DATABASE_URL"]
    return URL.create("mysql+pymysql", username=os.environ["DB_USERNAME"],password=os.environ["DB_PASSWORD"],
        host=os.getenv("DB_HOST","mariadb"),port=int(os.getenv("DB_PORT","3306")),
        database=os.environ["DB_DATABASE"],query={"charset":"utf8mb4"})

def make_engine():
    engine = create_engine(database_url(), pool_pre_ping=True)
    if engine.dialect.name == "sqlite":
        @event.listens_for(engine, "connect")
        def enable_fk(conn, _):
            conn.execute("PRAGMA foreign_keys=ON")
    return engine

engine = make_engine()

def get_db():
    with Session(engine) as db:
        try:
            yield db
        finally:
            db.rollback()

def one(db, query):
    row = db.execute(query).mappings().first()
    return dict(row) if row else None

def many(db, query):
    return [dict(row) for row in db.execute(query).mappings()]

def insert(db, tbl, **values):
    key = db.execute(tbl.insert().values(**values)).inserted_primary_key[0]
    return one(db, select(tbl).where(tbl.c.id == key))

def modify(db, tbl, key, **values):
    db.execute(tbl.update().where(tbl.c.id == key).values(**values))
    return one(db, select(tbl).where(tbl.c.id == key))

def public_user(user):
    return {k:v for k,v in user.items() if k not in ("password","remember_token","_jti")}
