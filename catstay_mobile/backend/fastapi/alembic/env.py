from alembic import context
from app.db import engine,metadata

# Database connection built from environment; secrets never written in ini.
if context.is_offline_mode():
    raise RuntimeError("CatStay migration needs an online connection to validate the legacy schema.")
else:
    with engine.connect() as connection:
        context.configure(connection=connection,target_metadata=metadata,
            version_table="alembic_version",compare_type=False,
            include_object=lambda obj,name,typ,reflected,compare_to: not (typ=="table" and name not in metadata.tables))
        with context.begin_transaction():
            context.run_migrations()
