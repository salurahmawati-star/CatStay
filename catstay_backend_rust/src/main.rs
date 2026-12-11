
use axum::{
    http::StatusCode,
    routing::{get, post},
    Json, Router,
};

use chrono::NaiveDate;
use serde::{Deserialize, Serialize};
use serde_json::{json, Value};

// ==========================================
// MODEL REQUEST ESTIMASI
// ==========================================

#[derive(Debug, Deserialize)]
struct EstimateRequest {
    check_in: NaiveDate,
    check_out: NaiveDate,
    room_price: u64,

    #[serde(default)]
    additional_services: Vec<u64>,
}

// ==========================================
// MODEL RESPONSE ESTIMASI
// ==========================================

#[derive(Debug, Serialize)]
struct EstimateResponse {
    duration: u64,
    room_price: u64,
    room_total: u64,
    additional_total: u64,
    total_price: u64,
}

// ==========================================
// MODEL KETERSEDIAAN KAMAR
// ==========================================

#[derive(Debug, Deserialize)]
struct AvailabilityRequest {
    check_in: NaiveDate,
    check_out: NaiveDate,
    capacity: u32,

    #[serde(default)]
    bookings: Vec<ExistingBooking>,
}

#[derive(Debug, Deserialize)]
struct ExistingBooking {
    check_in: NaiveDate,
    check_out: NaiveDate,
    status: String,
}

#[derive(Debug, Serialize)]
struct AvailabilityResponse {
    available: bool,
    capacity: u32,
    maximum_occupied: u32,
    remaining_capacity: u32,
}

// ==========================================
// VALIDASI DURASI PENITIPAN
// ==========================================

fn calculate_duration(
    check_in: NaiveDate,
    check_out: NaiveDate,
) -> Result<u64, String> {
    let duration = (check_out - check_in).num_days();

    if duration <= 0 {
        return Err(
            "Tanggal check-out harus setelah check-in."
                .to_string(),
        );
    }

    if duration > 365 {
        return Err(
            "Durasi penitipan maksimal 365 hari."
                .to_string(),
        );
    }

    Ok(duration as u64)
}

// ==========================================
// PERHITUNGAN ESTIMASI BIAYA
// ==========================================

fn calculate_estimate(
    request: &EstimateRequest,
) -> Result<EstimateResponse, String> {
    let duration = calculate_duration(
        request.check_in,
        request.check_out,
    )?;

    if request.room_price == 0 {
        return Err(
            "Harga kamar harus lebih dari nol.".to_string(),
        );
    }

    let room_total = request
        .room_price
        .checked_mul(duration)
        .ok_or("Nominal biaya kamar terlalu besar.")?;

    let additional_total = request
        .additional_services
        .iter()
        .try_fold(0_u64, |total, price| {
            total.checked_add(*price)
        })
        .ok_or("Nominal layanan tambahan terlalu besar.")?;

    let total_price = room_total
        .checked_add(additional_total)
        .ok_or("Total pembayaran terlalu besar.")?;

    Ok(EstimateResponse {
        duration,
        room_price: request.room_price,
        room_total,
        additional_total,
        total_price,
    })
}

// ==========================================
// PEMERIKSAAN KETERSEDIAAN KAMAR
// ==========================================

fn check_availability(
    request: &AvailabilityRequest,
) -> Result<AvailabilityResponse, String> {
    calculate_duration(
        request.check_in,
        request.check_out,
    )?;

    if request.capacity == 0 {
        return Err(
            "Kapasitas kamar harus lebih dari nol."
                .to_string(),
        );
    }

    for booking in &request.bookings {
        if booking.check_out <= booking.check_in {
            return Err(
                "Data tanggal booking tidak valid."
                    .to_string(),
            );
        }
    }

    let mut current_date = request.check_in;
    let mut maximum_occupied = 0_u32;

    while current_date < request.check_out {
        let occupied = request
            .bookings
            .iter()
            .filter(|booking| {
                matches!(
                    booking.status.as_str(),
                    "pending" | "confirmed" | "checked_in"
                ) && booking.check_in <= current_date
                    && booking.check_out > current_date
            })
            .count() as u32;

        maximum_occupied = maximum_occupied.max(occupied);

        current_date = current_date
            .succ_opt()
            .ok_or("Tanggal tidak valid.")?;
    }

    Ok(AvailabilityResponse {
        available: maximum_occupied < request.capacity,
        capacity: request.capacity,
        maximum_occupied,
        remaining_capacity: request
            .capacity
            .saturating_sub(maximum_occupied),
    })
}

// ==========================================
// HEALTH CHECK API
// ==========================================

async fn health() -> Json<Value> {
    Json(json!({
        "success": true,
        "service": "CatStay Rust Backend",
        "status": "healthy",
        "version": "0.1.0"
    }))
}

// ==========================================
// ENDPOINT ESTIMASI BIAYA
// ==========================================

async fn estimate(
    Json(request): Json<EstimateRequest>,
) -> (StatusCode, Json<Value>) {
    match calculate_estimate(&request) {
        Ok(result) => (
            StatusCode::OK,
            Json(json!({
                "success": true,
                "message": "Estimasi biaya berhasil dihitung.",
                "data": result
            })),
        ),
        Err(message) => (
            StatusCode::UNPROCESSABLE_ENTITY,
            Json(json!({
                "success": false,
                "message": message
            })),
        ),
    }
}

// ==========================================
// ENDPOINT KETERSEDIAAN KAMAR
// ==========================================

async fn availability(
    Json(request): Json<AvailabilityRequest>,
) -> (StatusCode, Json<Value>) {
    match check_availability(&request) {
        Ok(result) => (
            StatusCode::OK,
            Json(json!({
                "success": true,
                "message": "Ketersediaan kamar berhasil diperiksa.",
                "data": result
            })),
        ),
        Err(message) => (
            StatusCode::UNPROCESSABLE_ENTITY,
            Json(json!({
                "success": false,
                "message": message
            })),
        ),
    }
}

// ==========================================
// MAIN SERVER
// ==========================================

#[tokio::main]
async fn main() {
    let app = Router::new()
        .route("/health", get(health))
        .route("/api/estimate", post(estimate))
        .route("/api/availability", post(availability));

    let listener = tokio::net::TcpListener::bind(
        "0.0.0.0:8001",
    )
    .await
    .expect("Gagal menjalankan server Rust");

    println!("====================================");
    println!("CatStay Rust Backend");
    println!("Server running on port 8001");
    println!("====================================");

    axum::serve(listener, app)
        .await
        .expect("Server Rust mengalami kesalahan");
}

// ==========================================
// AUTOMATED TESTING
// ==========================================

#[cfg(test)]
mod tests {
    use super::*;

    fn date(value: &str) -> NaiveDate {
        NaiveDate::parse_from_str(value, "%Y-%m-%d")
            .unwrap()
    }

    fn estimate_request() -> EstimateRequest {
        EstimateRequest {
            check_in: date("2026-12-12"),
            check_out: date("2026-12-15"),
            room_price: 50000,
            additional_services: vec![35000, 15000],
        }
    }

    fn availability_request() -> AvailabilityRequest {
        AvailabilityRequest {
            check_in: date("2026-12-12"),
            check_out: date("2026-12-15"),
            capacity: 2,
            bookings: vec![],
        }
    }

    #[test]
    fn test_valid_duration() {
        let result = calculate_duration(
            date("2026-12-12"),
            date("2026-12-15"),
        ).unwrap();

        assert_eq!(result, 3);
    }

    #[test]
    fn test_same_date_rejected() {
        assert!(calculate_duration(
            date("2026-12-12"),
            date("2026-12-12"),
        ).is_err());
    }

    #[test]
    fn test_invalid_date_order() {
        assert!(calculate_duration(
            date("2026-12-15"),
            date("2026-12-12"),
        ).is_err());
    }

    #[test]
    fn test_maximum_duration() {
        assert!(calculate_duration(
            date("2026-01-01"),
            date("2027-01-02"),
        ).is_err());
    }

    #[test]
    fn test_estimate_with_services() {
        let result =
            calculate_estimate(&estimate_request()).unwrap();

        assert_eq!(result.duration, 3);
        assert_eq!(result.room_total, 150000);
        assert_eq!(result.additional_total, 50000);
        assert_eq!(result.total_price, 200000);
    }

    #[test]
    fn test_estimate_without_services() {
        let mut request = estimate_request();
        request.additional_services.clear();

        let result = calculate_estimate(&request).unwrap();

        assert_eq!(result.total_price, 150000);
    }

    #[test]
    fn test_invalid_room_price() {
        let mut request = estimate_request();
        request.room_price = 0;

        assert!(calculate_estimate(&request).is_err());
    }

    #[test]
    fn test_price_overflow() {
        let mut request = estimate_request();
        request.room_price = u64::MAX;

        assert!(calculate_estimate(&request).is_err());
    }

    #[test]
    fn test_room_available() {
        let result =
            check_availability(&availability_request())
                .unwrap();

        assert!(result.available);
        assert_eq!(result.remaining_capacity, 2);
    }

    #[test]
    fn test_room_full() {
        let mut request = availability_request();
        request.capacity = 1;

        request.bookings.push(ExistingBooking {
            check_in: date("2026-12-12"),
            check_out: date("2026-12-14"),
            status: "confirmed".to_string(),
        });

        let result = check_availability(&request).unwrap();

        assert!(!result.available);
        assert_eq!(result.remaining_capacity, 0);
    }

    #[test]
    fn test_cancelled_booking_ignored() {
        let mut request = availability_request();
        request.capacity = 1;

        request.bookings.push(ExistingBooking {
            check_in: date("2026-12-12"),
            check_out: date("2026-12-15"),
            status: "cancelled".to_string(),
        });

        assert!(check_availability(&request)
            .unwrap().available);
    }

    #[test]
    fn test_checkout_date_not_occupied() {
        let mut request = availability_request();
        request.capacity = 1;

        request.bookings.push(ExistingBooking {
            check_in: date("2026-12-10"),
            check_out: date("2026-12-12"),
            status: "confirmed".to_string(),
        });

        assert!(check_availability(&request)
            .unwrap().available);
    }

    #[test]
    fn test_invalid_capacity() {
        let mut request = availability_request();
        request.capacity = 0;

        assert!(check_availability(&request).is_err());
    }

    #[test]
    fn test_daily_capacity_calculation() {
        let mut request = availability_request();

        request.bookings = vec![
            ExistingBooking {
                check_in: date("2026-12-12"),
                check_out: date("2026-12-13"),
                status: "pending".to_string(),
            },
            ExistingBooking {
                check_in: date("2026-12-13"),
                check_out: date("2026-12-15"),
                status: "checked_in".to_string(),
            },
        ];

        let result = check_availability(&request).unwrap();

        assert!(result.available);
        assert_eq!(result.maximum_occupied, 1);
        assert_eq!(result.remaining_capacity, 1);
    }
}
