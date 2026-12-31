"""Adopt the original Laravel schema without modifying existing data."""
from alembic import op
from sqlalchemy import inspect

revision="20261231_01"
down_revision=None
branch_labels=None
depends_on=None

# Frozen contract of the nine business tables as of commit 72caad1.
columns={
    "users": "id name email email_verified_at password remember_token phone address photo role created_at updated_at",
    "cats": "id user_id name breed age gender notes photo created_at updated_at",
    "rooms": "id name description price_per_day capacity facilities photo is_active created_at updated_at",
    "additional_services": "id name description price is_active created_at updated_at",
    "bookings": "id booking_code user_id cat_id room_id check_in check_out duration room_price room_total additional_total total_price notes status created_at updated_at",
    "booking_services": "id booking_id additional_service_id price quantity subtotal created_at updated_at",
    "payments": "id booking_id payment_method amount payment_proof status paid_at verified_at notes created_at updated_at",
    "daily_reports": "id booking_id report_date health food drink activity cleanliness notes photo created_at updated_at",
    "notifications": "id user_id booking_id title message type is_read read_at created_at updated_at",
}
def upgrade():
    inspector=inspect(op.get_bind())
    existing=set(inspector.get_table_names())
    errors=[]
    for name,required in columns.items():
        if name not in existing:
            errors.append(f"Tabel belum ada: {name}")
            continue
        actual={c["name"] for c in inspector.get_columns(name)}
        missing=set(required.split())-actual
        if missing:
            errors.append(f"{name}: kolom kurang {', '.join(sorted(missing))}")
    if errors:
        raise RuntimeError("Schema CatStay belum cocok. Jalankan migrasi Laravel awal untuk database yang benar. "+"; ".join(errors))

def downgrade():
    # Never drop the legacy schema.
    pass
