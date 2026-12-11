
import json

import httpx
import pytest

from fastapi.testclient import TestClient

import main


client = TestClient(main.app)


# ==========================================
# MOCK BACKEND
# ==========================================

@pytest.fixture
def backend_mock(monkeypatch):

    requests = []

    def handler(request):
        requests.append(request)

        path = request.url.path

        if path in ("/health", "/up"):
            return httpx.Response(
                200,
                json={"status": "healthy"},
            )

        if path == "/api/login":
            return httpx.Response(
                200,
                json={
                    "success": True,
                    "token": "test-token",
                },
            )

        if path == "/api/register":
            return httpx.Response(
                201,
                json={"success": True},
            )

        if path == "/api/rooms":
            return httpx.Response(
                200,
                json={
                    "success": True,
                    "data": [
                        {
                            "id": 1,
                            "name": "Standard Room",
                            "price_per_day": 50000,
                        }
                    ],
                },
            )

        if path == "/api/profile":

            if request.headers.get(
                "authorization"
            ) != "Bearer test-token":

                return httpx.Response(
                    401,
                    json={
                        "message": "Unauthenticated."
                    },
                )

            return httpx.Response(
                200,
                json={
                    "success": True,
                    "data": {"name": "Pengguna"},
                },
            )

        if path == "/api/bookings/estimate":
            return httpx.Response(
                200,
                json={
                    "success": True,
                    "data": {
                        "duration": 3,
                        "total_price": 200000,
                    },
                },
            )

        if path == "/api/cats/1/photo":

            if request.method == "POST":
                return httpx.Response(
                    200,
                    json={"success": True},
                )

            return httpx.Response(
                200,
                content=b"test-image",
                headers={
                    "Content-Type": "image/png",
                    "Cache-Control": "private, no-store",
                },
            )

        return httpx.Response(
            404,
            json={"message": "Not found"},
        )

    original_client = httpx.AsyncClient

    def mock_client(*args, **kwargs):
        kwargs["transport"] = httpx.MockTransport(
            handler
        )

        return original_client(
            *args, **kwargs
        )

    monkeypatch.setattr(
        main.httpx,
        "AsyncClient",
        mock_client,
    )

    return requests


# ==========================================
# SYSTEM TEST
# ==========================================

def test_root():
    response = client.get("/")

    assert response.status_code == 200
    assert response.json()["success"] is True


def test_health():
    response = client.get("/health")

    assert response.status_code == 200
    assert response.json()["status"] == "healthy"


def test_swagger():
    response = client.get("/docs")

    assert response.status_code == 200
    assert "Swagger UI" in response.text


def test_openapi():
    response = client.get("/openapi.json")

    assert response.status_code == 200

    paths = response.json()["paths"]

    assert "/api/login" in paths
    assert "/api/rooms" in paths
    assert "/api/bookings" in paths


def test_services_health(backend_mock):
    response = client.get("/health/services")

    assert response.status_code == 200
    assert response.json()["success"] is True

    assert response.json()["services"] == {
        "laravel": "healthy",
        "rust": "healthy",
        "go": "healthy",
    }


# ==========================================
# AUTHENTICATION TEST
# ==========================================

def test_login(backend_mock):
    response = client.post(
        "/api/login",
        json={
            "email": "test@example.com",
            "password": "password123",
        },
    )

    assert response.status_code == 200
    assert response.json()["token"] == "test-token"

    forwarded = json.loads(
        backend_mock[-1].content
    )

    assert forwarded["email"] == "test@example.com"


def test_register(backend_mock):
    response = client.post(
        "/api/register",
        json={
            "name": "Pengguna",
            "email": "test@example.com",
            "phone": "081234567890",
            "password": "password123",
            "password_confirmation": "password123",
        },
    )

    assert response.status_code == 201


def test_invalid_login():
    response = client.post(
        "/api/login",
        json={"email": "test@example.com"},
    )

    assert response.status_code == 422


def test_profile_with_token(backend_mock):
    response = client.get(
        "/api/profile",
        headers={
            "Authorization": "Bearer test-token"
        },
    )

    assert response.status_code == 200

    assert backend_mock[-1].headers[
        "authorization"
    ] == "Bearer test-token"


def test_profile_without_token(backend_mock):
    response = client.get("/api/profile")

    assert response.status_code == 401


# ==========================================
# CATALOG DAN BOOKING TEST
# ==========================================

def test_rooms(backend_mock):
    response = client.get("/api/rooms")

    assert response.status_code == 200

    assert response.json()["data"][0]["name"] == (
        "Standard Room"
    )


def test_booking_estimate(backend_mock):
    response = client.post(
        "/api/bookings/estimate",
        headers={
            "Authorization": "Bearer test-token"
        },
        json={
            "cat_id": 1,
            "room_id": 1,
            "check_in": "2026-12-12",
            "check_out": "2026-12-15",
            "additional_services": [1, 2],
        },
    )

    assert response.status_code == 200

    assert response.json()["data"][
        "total_price"
    ] == 200000


def test_query_parameters(backend_mock):
    client.get("/api/rooms?page=2")

    assert backend_mock[-1].url.params[
        "page"
    ] == "2"


# ==========================================
# FILE TEST
# ==========================================

def test_upload_file(backend_mock):
    response = client.post(
        "/api/cats/1/photo",
        headers={
            "Authorization": "Bearer test-token"
        },
        files={
            "file": (
                "cat.png",
                b"test-image",
                "image/png",
            )
        },
    )

    assert response.status_code == 200

    assert "multipart/form-data" in (
        backend_mock[-1].headers["content-type"]
    )

    assert b"test-image" in (
        backend_mock[-1].content
    )


def test_download_file(backend_mock):
    response = client.get(
        "/api/cats/1/photo",
        headers={
            "Authorization": "Bearer test-token"
        },
    )

    assert response.status_code == 200

    assert response.headers[
        "content-type"
    ] == "image/png"

    assert response.content == b"test-image"


# ==========================================
# ERROR HANDLING TEST
# ==========================================

def test_backend_not_found(backend_mock):
    response = client.get("/api/unknown")

    assert response.status_code == 404


def test_backend_unavailable(monkeypatch):

    def handler(request):
        raise httpx.ConnectError(
            "Connection failed",
            request=request,
        )

    original_client = httpx.AsyncClient

    def mock_client(*args, **kwargs):
        kwargs["transport"] = httpx.MockTransport(
            handler
        )

        return original_client(*args, **kwargs)

    monkeypatch.setattr(
        main.httpx,
        "AsyncClient",
        mock_client,
    )

    response = client.get("/api/rooms")

    assert response.status_code == 503


def test_backend_timeout(monkeypatch):

    def handler(request):
        raise httpx.ReadTimeout(
            "Request timeout",
            request=request,
        )

    original_client = httpx.AsyncClient

    def mock_client(*args, **kwargs):
        kwargs["transport"] = httpx.MockTransport(
            handler
        )

        return original_client(*args, **kwargs)

    monkeypatch.setattr(
        main.httpx,
        "AsyncClient",
        mock_client,
    )

    response = client.get("/api/rooms")

    assert response.status_code == 504
