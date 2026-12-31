import hashlib
import hmac
import os
import secrets
from datetime import timedelta
import bcrypt
import jwt
from fastapi import Depends, HTTPException
from fastapi.security import HTTPBearer, HTTPAuthorizationCredentials
from sqlalchemy import select
from .db import get_db, users, sessions, now, one
JWT_SECRET = os.environ["JWT_SECRET"]
if len(JWT_SECRET) < 32:
    raise RuntimeError("JWT_SECRET wajib minimal 32 karakter")
bearer = HTTPBearer(auto_error=False)
def fail(code, message, errors=None):
    detail = {"success":False,"message":message}
    if errors:
        detail["errors"] = errors
    raise HTTPException(code,detail=detail,headers={"WWW-Authenticate":"Bearer"} if code==401 else None)
def validate_password(password, confirmation):
    if password != confirmation:
        fail(422,"Konfirmasi kata sandi tidak sesuai.",{"password":["Konfirmasi tidak sesuai."]})
    if len(password.encode()) > 72:
        fail(422,"Kata sandi maksimal 72 byte.")
def hash_password(password):
    return bcrypt.hashpw(password.encode(),bcrypt.gensalt(rounds=12)).decode().replace("$2b$","$2y$",1)
def check_password(password, hashed):
    try:
        return bcrypt.checkpw(password.encode()[:72],hashed.encode())
    except (ValueError,TypeError,AttributeError):
        return False
# For nonexistent accounts: same bcrypt work as a real account.
DUMMY_HASH = bcrypt.hashpw(b"catstay-invalid-account",bcrypt.gensalt(rounds=12)).decode()
def fingerprint(user):
    return hmac.new(JWT_SECRET.encode(),(user["password"]+"|"+user["role"]).encode(),hashlib.sha256).hexdigest()
def create_token(db,user):
    jti=secrets.token_hex(32)
    expiry=now()+timedelta(days=7)
    db.execute(sessions.delete().where(sessions.c.expires_at <= now()))
    db.execute(sessions.insert().values(jti=jti,user_id=user["id"],
        credential_fingerprint=fingerprint(user),expires_at=expiry))
    return jwt.encode({"sub":str(user["id"]),"jti":jti,"iat":now(),"exp":expiry,"iss":"catstay","aud":"catstay-mobile"},
                      JWT_SECRET,algorithm="HS256")
def current_user(credentials: HTTPAuthorizationCredentials|None=Depends(bearer),db=Depends(get_db)):
    if credentials is None:
        fail(401,"Unauthenticated.")
    try:
        payload=jwt.decode(credentials.credentials,JWT_SECRET,algorithms=["HS256"],issuer="catstay",audience="catstay-mobile",
            options={"require":["sub","jti","iat","exp"]})
        uid=int(payload["sub"])
        session=one(db,select(sessions).where(sessions.c.jti==payload["jti"],sessions.c.user_id==uid,
                                               sessions.c.expires_at>now()))
        user=one(db,select(users).where(users.c.id==uid))
        if not session or not user or not hmac.compare_digest(session["credential_fingerprint"],fingerprint(user)):
            fail(401,"Sesi tidak berlaku. Silakan login kembali.")
        return {**user,"_jti":payload["jti"]}
    except (jwt.PyJWTError,ValueError,TypeError,KeyError):
        fail(401,"Sesi tidak berlaku. Silakan login kembali.")
def customer(user=Depends(current_user)):
    if user["role"]!="customer":
        fail(403,"Anda tidak memiliki hak akses.")
    return user
def officer(user=Depends(current_user)):
    if user["role"] not in ("admin","staff"):
        fail(403,"Anda tidak memiliki hak akses.")
    return user
