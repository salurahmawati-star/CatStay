
import os

import httpx

from fastapi import FastAPI, Request, HTTPException, Depends
from fastapi.responses import Response
from fastapi.security import HTTPBearer, HTTPAuthorizationCredentials
from pydantic import BaseModel, Field
from datetime import date
from typing import Optional


# ==========================================
# KONFIGURASI BACKEND
# ==========================================

LARAVEL_URL = os.getenv(
    "LARAVEL_URL", "http://laravel:8000"
)

RUST_URL = os.getenv(
    "RUST_URL", "http://rust:8001"
)

GO_URL = os.getenv(
    "GO_URL", "http://go:8002"
)

app = FastAPI(
    title="CatStay API Gateway",
    description=(
        "REST API CatStay Mobile untuk autentikasi, "
        "pemesanan, pembayaran, laporan harian, "
        "dan notifikasi."
    ),
    version="1.0.0",
)

security = HTTPBearer(auto_error=False)


# ==========================================
# MODEL REQUEST
# ==========================================

class RegisterRequest(BaseModel):
    name: str
    email: str
    phone: str
    password: str
    password_confirmation: str


class LoginRequest(BaseModel):
    email: str
    password: str


class CatRequest(BaseModel):
    name: str
    breed: str
    age: str
    gender: str
    notes: Optional[str] = None


class BookingRequest(BaseModel):
    cat_id: int
    room_id: int
    check_in: date
    check_out: date
    additional_services: list[int] = Field(
        default_factory=list
    )
    notes: Optional[str] = None


class PaymentRequest(BaseModel):
    payment_method: str


class ProfileRequest(BaseModel):
    name: str
    email: str
    phone: str
    address: str


class PasswordRequest(BaseModel):
    current_password: str
    password: str
    password_confirmation: str


# ==========================================
# FUNGSI PENERUS REQUEST
# ==========================================

async def forward_request(
    request: Request,
    base_url: str,
    path: str,
):
    headers = {
        "Accept": "application/json"
    }

    for name in [
        "authorization",
        "content-type",
    ]:
        value = request.headers.get(name)

        if value:
            headers[name] = value

    body = await request.body()

    if len(body) > 10 * 1024 * 1024:
        raise HTTPException(
            status_code=413,
            detail="Ukuran request terlalu besar.",
        )

    try:
        async with httpx.AsyncClient(
            timeout=30.0,
            follow_redirects=False,
        ) as client:

            result = await client.request(
                method=request.method,
                url=f"{base_url}{path}",
                headers=headers,
                params=list(
                    request.query_params.multi_items()
                ),
                content=body,
            )

    except httpx.TimeoutException:
        raise HTTPException(
            status_code=504,
            detail="Backend mengalami timeout.",
        )

    except httpx.RequestError:
        raise HTTPException(
            status_code=503,
            detail="Backend tidak dapat dihubungi.",
        )

    response_headers = {}

    for name in [
        "content-type",
        "content-disposition",
        "cache-control",
        "x-content-type-options",
        "retry-after",
        "www-authenticate",
    ]:
        if name in result.headers:
            response_headers[name] = result.headers[name]

    return Response(
        content=result.content,
        status_code=result.status_code,
        headers=response_headers,
    )


async def laravel(request: Request, path: str):
    return await forward_request(
        request,
        LARAVEL_URL,
        f"/api/{path}",
    )


# ==========================================
# ROOT DAN HEALTH CHECK
# ==========================================

@app.get("/", tags=["System"])
async def root():
    return {
        "success": True,
        "service": "CatStay API Gateway",
        "version": "1.0.0",
        "documentation": "/docs",
    }


@app.get("/health", tags=["System"])
async def health():
    return {
        "success": True,
        "service": "CatStay FastAPI",
        "status": "healthy",
    }


@app.get("/health/services", tags=["System"])
async def services_health():

    services = {
        "laravel": f"{LARAVEL_URL}/up",
        "rust": f"{RUST_URL}/health",
        "go": f"{GO_URL}/health",
    }

    results = {}

    async with httpx.AsyncClient(
        timeout=5.0
    ) as client:

        for name, url in services.items():

            try:
                response = await client.get(url)

                results[name] = (
                    "healthy"
                    if response.status_code == 200
                    else "unhealthy"
                )

            except httpx.RequestError:
                results[name] = "unavailable"

    return {
        "success": all(
            value == "healthy"
            for value in results.values()
        ),
        "services": results,
    }


# ==========================================
# AUTHENTICATION
# ==========================================

@app.post("/api/register", tags=["Authentication"])
async def register(
    data: RegisterRequest,
    request: Request,
):
    return await laravel(request, "register")


@app.post("/api/login", tags=["Authentication"])
async def login(
    data: LoginRequest,
    request: Request,
):
    return await laravel(request, "login")


@app.post("/api/logout", tags=["Authentication"])
async def logout(
    request: Request,
    token: Optional[
        HTTPAuthorizationCredentials
    ] = Depends(security),
):
    return await laravel(request, "logout")


# ==========================================
# ROOM DAN ADDITIONAL SERVICES
# ==========================================

@app.get("/api/rooms", tags=["Rooms"])
async def rooms(request: Request):
    return await laravel(request, "rooms")


@app.get("/api/rooms/{room_id}", tags=["Rooms"])
async def room_detail(
    room_id: int,
    request: Request,
):
    return await laravel(
        request, f"rooms/{room_id}"
    )


@app.get(
    "/api/additional-services",
    tags=["Additional Services"],
)
async def additional_services(request: Request):
    return await laravel(
        request, "additional-services"
    )


@app.get(
    "/api/additional-services/{service_id}",
    tags=["Additional Services"],
)
async def additional_service_detail(
    service_id: int,
    request: Request,
):
    return await laravel(
        request,
        f"additional-services/{service_id}",
    )


# ==========================================
# PROFILE
# ==========================================

@app.get("/api/profile", tags=["Profile"])
async def profile(
    request: Request,
    token=Depends(security),
):
    return await laravel(request, "profile")


@app.put("/api/profile", tags=["Profile"])
async def update_profile(
    data: ProfileRequest,
    request: Request,
    token=Depends(security),
):
    return await laravel(request, "profile")


@app.put("/api/change-password", tags=["Profile"])
async def change_password(
    data: PasswordRequest,
    request: Request,
    token=Depends(security),
):
    return await laravel(
        request, "change-password"
    )


# ==========================================
# CAT MANAGEMENT
# ==========================================

@app.get("/api/cats", tags=["Cats"])
async def cats(
    request: Request,
    token=Depends(security),
):
    return await laravel(request, "cats")


@app.post("/api/cats", tags=["Cats"])
async def create_cat(
    data: CatRequest,
    request: Request,
    token=Depends(security),
):
    return await laravel(request, "cats")


@app.get("/api/cats/{cat_id}", tags=["Cats"])
async def cat_detail(
    cat_id: int,
    request: Request,
    token=Depends(security),
):
    return await laravel(
        request, f"cats/{cat_id}"
    )


@app.put("/api/cats/{cat_id}", tags=["Cats"])
async def update_cat(
    cat_id: int,
    data: CatRequest,
    request: Request,
    token=Depends(security),
):
    return await laravel(
        request, f"cats/{cat_id}"
    )


@app.delete("/api/cats/{cat_id}", tags=["Cats"])
async def delete_cat(
    cat_id: int,
    request: Request,
    token=Depends(security),
):
    return await laravel(
        request, f"cats/{cat_id}"
    )


# ==========================================
# BOOKING
# ==========================================

@app.get("/api/bookings", tags=["Bookings"])
async def bookings(
    request: Request,
    token=Depends(security),
):
    return await laravel(request, "bookings")


@app.post(
    "/api/bookings/estimate",
    tags=["Bookings"],
)
async def booking_estimate(
    data: BookingRequest,
    request: Request,
    token=Depends(security),
):
    return await laravel(
        request, "bookings/estimate"
    )


@app.post("/api/bookings", tags=["Bookings"])
async def create_booking(
    data: BookingRequest,
    request: Request,
    token=Depends(security),
):
    return await laravel(request, "bookings")


@app.get(
    "/api/bookings/{booking_id}",
    tags=["Bookings"],
)
async def booking_detail(
    booking_id: int,
    request: Request,
    token=Depends(security),
):
    return await laravel(
        request, f"bookings/{booking_id}"
    )


@app.put(
    "/api/bookings/{booking_id}/cancel",
    tags=["Bookings"],
)
async def cancel_booking(
    booking_id: int,
    request: Request,
    token=Depends(security),
):
    return await laravel(
        request,
        f"bookings/{booking_id}/cancel",
    )


# ==========================================
# PAYMENT
# ==========================================

@app.get(
    "/api/bookings/{booking_id}/payment",
    tags=["Payments"],
)
async def payment_detail(
    booking_id: int,
    request: Request,
    token=Depends(security),
):
    return await laravel(
        request,
        f"bookings/{booking_id}/payment",
    )


@app.post(
    "/api/bookings/{booking_id}/payment",
    tags=["Payments"],
)
async def create_payment(
    booking_id: int,
    data: PaymentRequest,
    request: Request,
    token=Depends(security),
):
    return await laravel(
        request,
        f"bookings/{booking_id}/payment",
    )


# ==========================================
# NOTIFICATIONS
# ==========================================

@app.get(
    "/api/notifications",
    tags=["Notifications"],
)
async def notifications(
    request: Request,
    token=Depends(security),
):
    return await laravel(
        request, "notifications"
    )


@app.get(
    "/api/notifications/unread-count",
    tags=["Notifications"],
)
async def unread_count(
    request: Request,
    token=Depends(security),
):
    return await laravel(
        request,
        "notifications/unread-count",
    )


@app.put(
    "/api/notifications/read-all",
    tags=["Notifications"],
)
async def read_all(
    request: Request,
    token=Depends(security),
):
    return await laravel(
        request, "notifications/read-all"
    )


@app.get(
    "/api/notifications/{notification_id}",
    tags=["Notifications"],
)
async def notification_detail(
    notification_id: int,
    request: Request,
    token=Depends(security),
):
    return await laravel(
        request,
        f"notifications/{notification_id}",
    )


@app.put(
    "/api/notifications/{notification_id}/read",
    tags=["Notifications"],
)
async def read_notification(
    notification_id: int,
    request: Request,
    token=Depends(security),
):
    return await laravel(
        request,
        f"notifications/{notification_id}/read",
    )


# ==========================================
# DAILY REPORTS
# ==========================================

@app.get(
    "/api/bookings/{booking_id}/reports",
    tags=["Daily Reports"],
)
async def daily_reports(
    booking_id: int,
    request: Request,
    token=Depends(security),
):
    return await laravel(
        request,
        f"bookings/{booking_id}/reports",
    )


@app.get(
    "/api/bookings/{booking_id}/reports/{report_id}",
    tags=["Daily Reports"],
)
async def report_detail(
    booking_id: int,
    report_id: int,
    request: Request,
    token=Depends(security),
):
    return await laravel(
        request,
        f"bookings/{booking_id}/reports/{report_id}",
    )


# ==========================================
# PROXY ENDPOINT LAINNYA
# ==========================================
# Mendukung upload/download file,
# endpoint admin, dan endpoint staff.
# Hak akses tetap diperiksa Laravel.

@app.api_route(
    "/api/{path:path}",
    methods=[
        "GET", "POST", "PUT",
        "PATCH", "DELETE"
    ],
    include_in_schema=False,
)
async def laravel_proxy(
    path: str,
    request: Request,
):
    if any(
        segment in (".", "..")
        for segment in path.split("/")
    ) or any(
        char in path
        for char in ("\\", "?", "#", "%")
    ):
        raise HTTPException(
            status_code=400,
            detail="Path tidak valid.",
        )

    return await laravel(request, path)
