# CatStay Backend

Flutter calls FastAPI at port 8003. FastAPI accesses MariaDB directly through SQLAlchemy.
Laravel/Filament at port 8000 uses the same tables and private storage for admin and staff.
Alembic adopts the existing schema and manages the new mobile_sessions table (JWT logout and expiry).
Legacy Laravel migrations remain for initial schema/Filament installation. Do not run migrate:fresh or Alembic downgrade on existing data.
