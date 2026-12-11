package main

import (
	"bytes"
	"encoding/json"
	"net/http"
	"net/http/httptest"
	"testing"
)

func validRequest(event string) NotificationRequest {
	return NotificationRequest{
		Event:       event,
		UserID:      1,
		BookingID:   1,
		BookingCode: "CS-TEST001",
		CatName:     "Mochi",
	}
}

// ==========================================
// TEST SELURUH EVENT NOTIFIKASI
// ==========================================

func TestNotificationEvents(t *testing.T) {
	tests := []struct {
		event string
		title string
		kind  string
	}{
		{
			"booking_created",
			"Pesanan Berhasil Dibuat",
			"booking",
		},
		{
			"booking_cancelled",
			"Pesanan Dibatalkan",
			"booking",
		},
		{
			"payment_created",
			"Pembayaran Dibuat",
			"payment",
		},
		{
			"payment_verified",
			"Pembayaran Berhasil",
			"payment",
		},
		{
			"payment_rejected",
			"Pembayaran Ditolak",
			"payment",
		},
		{
			"checked_in",
			"Check-in Berhasil",
			"booking",
		},
		{
			"daily_report",
			"Laporan Harian Tersedia",
			"daily_report",
		},
		{
			"checked_out",
			"Penitipan Selesai",
			"booking",
		},
	}

	for _, tc := range tests {
		t.Run(tc.event, func(t *testing.T) {
			result, err := processNotification(
				validRequest(tc.event),
			)

			if err != nil {
				t.Fatal(err)
			}

			if result.Title != tc.title {
				t.Errorf(
					"Title: got %s, want %s",
					result.Title,
					tc.title,
				)
			}

			if result.Type != tc.kind {
				t.Errorf("Jenis notifikasi tidak sesuai")
			}

			if result.IsRead {
				t.Error("Notifikasi baru harus unread")
			}

			if result.Message == "" {
				t.Error("Pesan tidak boleh kosong")
			}

			if result.UserID != 1 || result.BookingID != 1 {
				t.Error("ID notifikasi tidak sesuai")
			}
		})
	}
}

// ==========================================
// TEST VALIDASI DATA
// ==========================================

func TestInvalidEvent(t *testing.T) {
	_, err := processNotification(
		validRequest("unknown"),
	)

	if err == nil {
		t.Fatal("Event tidak valid harus ditolak")
	}
}

func TestInvalidUserID(t *testing.T) {
	req := validRequest("booking_created")
	req.UserID = 0

	_, err := processNotification(req)

	if err == nil {
		t.Fatal("User ID tidak valid harus ditolak")
	}
}

func TestInvalidBookingID(t *testing.T) {
	req := validRequest("booking_created")
	req.BookingID = 0

	_, err := processNotification(req)

	if err == nil {
		t.Fatal("Booking ID tidak valid harus ditolak")
	}
}

func TestEmptyBookingCode(t *testing.T) {
	req := validRequest("booking_created")
	req.BookingCode = ""

	_, err := processNotification(req)

	if err == nil {
		t.Fatal("Kode booking kosong harus ditolak")
	}
}

func TestEmptyCatName(t *testing.T) {
	req := validRequest("daily_report")
	req.CatName = ""

	_, err := processNotification(req)

	if err == nil {
		t.Fatal("Nama kucing kosong harus ditolak")
	}
}

// ==========================================
// TEST HTTP ENDPOINT
// ==========================================

func TestHealthEndpoint(t *testing.T) {
	req := httptest.NewRequest(
		http.MethodGet,
		"/health",
		nil,
	)

	rec := httptest.NewRecorder()
	newRouter().ServeHTTP(rec, req)

	if rec.Code != http.StatusOK {
		t.Fatalf("Status: %d", rec.Code)
	}
}

func TestNotificationEndpoint(t *testing.T) {
	body, err := json.Marshal(
		validRequest("booking_created"),
	)

	if err != nil {
		t.Fatal(err)
	}

	req := httptest.NewRequest(
		http.MethodPost,
		"/api/notifications/process",
		bytes.NewReader(body),
	)

	req.Header.Set(
		"Content-Type",
		"application/json",
	)

	rec := httptest.NewRecorder()
	newRouter().ServeHTTP(rec, req)

	if rec.Code != http.StatusOK {
		t.Fatalf("Status: %d", rec.Code)
	}

	var result APIResponse

	if err := json.Unmarshal(
		rec.Body.Bytes(),
		&result,
	); err != nil {
		t.Fatal(err)
	}

	if !result.Success {
		t.Fatal("Pemrosesan notifikasi gagal")
	}
}

func TestInvalidJSON(t *testing.T) {
	req := httptest.NewRequest(
		http.MethodPost,
		"/api/notifications/process",
		bytes.NewBufferString("invalid json"),
	)

	rec := httptest.NewRecorder()
	newRouter().ServeHTTP(rec, req)

	if rec.Code != http.StatusBadRequest {
		t.Fatalf("Status: %d", rec.Code)
	}
}

func TestInvalidEventEndpoint(t *testing.T) {
	body, _ := json.Marshal(
		validRequest("invalid"),
	)

	req := httptest.NewRequest(
		http.MethodPost,
		"/api/notifications/process",
		bytes.NewReader(body),
	)

	rec := httptest.NewRecorder()
	newRouter().ServeHTTP(rec, req)

	if rec.Code != http.StatusUnprocessableEntity {
		t.Fatalf("Status: %d", rec.Code)
	}
}

func TestWrongMethod(t *testing.T) {
	req := httptest.NewRequest(
		http.MethodGet,
		"/api/notifications/process",
		nil,
	)

	rec := httptest.NewRecorder()
	newRouter().ServeHTTP(rec, req)

	if rec.Code != http.StatusMethodNotAllowed {
		t.Fatalf("Status: %d", rec.Code)
	}
}
