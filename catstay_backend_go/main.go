package main

import (
	"encoding/json"
	"errors"
	"fmt"
	"io"
	"log"
	"net/http"
	"strings"
	"time"
)

// ==========================================
// MODEL REQUEST DAN RESPONSE
// ==========================================

type NotificationRequest struct {
	Event       string `json:"event"`
	UserID      int64  `json:"user_id"`
	BookingID   int64  `json:"booking_id"`
	BookingCode string `json:"booking_code"`
	CatName     string `json:"cat_name"`
}

type Notification struct {
	UserID    int64  `json:"user_id"`
	BookingID int64  `json:"booking_id"`
	Title     string `json:"title"`
	Message   string `json:"message"`
	Type      string `json:"type"`
	IsRead    bool   `json:"is_read"`
}

type APIResponse struct {
	Success bool   `json:"success"`
	Message string `json:"message"`
	Data    any    `json:"data,omitempty"`
}

// ==========================================
// PEMROSESAN NOTIFIKASI
// ==========================================

func processNotification(
	req NotificationRequest,
) (Notification, error) {

	req.BookingCode = strings.TrimSpace(req.BookingCode)
	req.CatName = strings.TrimSpace(req.CatName)

	if req.UserID <= 0 {
		return Notification{}, errors.New(
			"user_id tidak valid",
		)
	}

	if req.BookingID <= 0 {
		return Notification{}, errors.New(
			"booking_id tidak valid",
		)
	}

	if req.BookingCode == "" || len(req.BookingCode) > 100 {
		return Notification{}, errors.New(
			"Kode pemesanan tidak valid",
		)
	}

	if req.CatName == "" || len(req.CatName) > 400 {
		return Notification{}, errors.New(
			"Nama kucing tidak valid",
		)
	}

	result := Notification{
		UserID:    req.UserID,
		BookingID: req.BookingID,
		IsRead:    false,
	}

	switch req.Event {

	case "booking_created":
		result.Title = "Pesanan Berhasil Dibuat"
		result.Message = fmt.Sprintf(
			"Pesanan %s untuk %s berhasil dibuat.",
			req.BookingCode,
			req.CatName,
		)
		result.Type = "booking"

	case "booking_cancelled":
		result.Title = "Pesanan Dibatalkan"
		result.Message = fmt.Sprintf(
			"Pesanan %s telah dibatalkan.",
			req.BookingCode,
		)
		result.Type = "booking"

	case "payment_created":
		result.Title = "Pembayaran Dibuat"
		result.Message = fmt.Sprintf(
			"Pembayaran untuk pesanan %s sedang menunggu proses pembayaran.",
			req.BookingCode,
		)
		result.Type = "payment"

	case "payment_verified":
		result.Title = "Pembayaran Berhasil"
		result.Message = fmt.Sprintf(
			"Pembayaran untuk pesanan %s telah diverifikasi.",
			req.BookingCode,
		)
		result.Type = "payment"

	case "payment_rejected":
		result.Title = "Pembayaran Ditolak"
		result.Message = fmt.Sprintf(
			"Pembayaran untuk pesanan %s ditolak. Silakan periksa kembali pembayaran.",
			req.BookingCode,
		)
		result.Type = "payment"

	case "checked_in":
		result.Title = "Check-in Berhasil"
		result.Message = fmt.Sprintf(
			"%s telah masuk ke penitipan CatStay.",
			req.CatName,
		)
		result.Type = "booking"

	case "daily_report":
		result.Title = "Laporan Harian Tersedia"
		result.Message = fmt.Sprintf(
			"Laporan kondisi harian %s sudah tersedia.",
			req.CatName,
		)
		result.Type = "daily_report"

	case "checked_out":
		result.Title = "Penitipan Selesai"
		result.Message = fmt.Sprintf(
			"Penitipan %s telah selesai. Terima kasih telah menggunakan CatStay.",
			req.CatName,
		)
		result.Type = "booking"

	default:
		return Notification{}, errors.New(
			"Jenis event tidak dikenali",
		)
	}

	return result, nil
}

// ==========================================
// JSON RESPONSE
// ==========================================

func writeJSON(
	w http.ResponseWriter,
	status int,
	data any,
) {
	w.Header().Set(
		"Content-Type",
		"application/json",
	)

	w.WriteHeader(status)
	_ = json.NewEncoder(w).Encode(data)
}

// ==========================================
// HEALTH CHECK
// ==========================================

func healthHandler(
	w http.ResponseWriter,
	r *http.Request,
) {
	writeJSON(w, http.StatusOK, map[string]any{
		"success": true,
		"service": "CatStay Go Backend",
		"status":  "healthy",
		"version": "0.1.0",
	})
}

// ==========================================
// NOTIFICATION ENDPOINT
// ==========================================

func notificationHandler(
	w http.ResponseWriter,
	r *http.Request,
) {
	r.Body = http.MaxBytesReader(
		w, r.Body, 64*1024,
	)

	var req NotificationRequest

	decoder := json.NewDecoder(r.Body)
	decoder.DisallowUnknownFields()

	if err := decoder.Decode(&req); err != nil {
		writeJSON(w, http.StatusBadRequest, APIResponse{
			Success: false,
			Message: "Format request tidak valid.",
		})
		return
	}

	if err := decoder.Decode(&struct{}{}); err != io.EOF {
		writeJSON(w, http.StatusBadRequest, APIResponse{
			Success: false,
			Message: "Request harus berisi satu objek JSON.",
		})
		return
	}

	result, err := processNotification(req)

	if err != nil {
		writeJSON(
			w,
			http.StatusUnprocessableEntity,
			APIResponse{
				Success: false,
				Message: err.Error(),
			},
		)
		return
	}

	writeJSON(w, http.StatusOK, APIResponse{
		Success: true,
		Message: "Notifikasi berhasil diproses.",
		Data:    result,
	})
}

// ==========================================
// ROUTING
// ==========================================

func newRouter() *http.ServeMux {
	mux := http.NewServeMux()

	mux.HandleFunc(
		"GET /health",
		healthHandler,
	)

	mux.HandleFunc(
		"POST /api/notifications/process",
		notificationHandler,
	)

	return mux
}

// ==========================================
// MAIN SERVER
// ==========================================

func main() {
	server := &http.Server{
		Addr:              ":8002",
		Handler:           newRouter(),
		ReadHeaderTimeout: 5 * time.Second,
		ReadTimeout:       10 * time.Second,
		WriteTimeout:      10 * time.Second,
		IdleTimeout:       30 * time.Second,
	}

	log.Println("==============================")
	log.Println("CatStay Go Backend")
	log.Println("Server running on port 8002")
	log.Println("==============================")

	log.Fatal(server.ListenAndServe())
}
