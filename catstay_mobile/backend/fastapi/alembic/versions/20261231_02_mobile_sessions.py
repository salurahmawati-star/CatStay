"""Create revocable JWT sessions for FastAPI."""
from alembic import op
import sqlalchemy as sa
from sqlalchemy.dialects.mysql import BIGINT
revision="20261231_02"
down_revision="20261231_01"
branch_labels=None
depends_on=None

def upgrade():
    # Match Laravel's unsigned BIGINT users.id on MariaDB; SQLite for tests.
    user_id=sa.BigInteger().with_variant(sa.Integer(),"sqlite").with_variant(BIGINT(unsigned=True),"mysql")
    inspector=sa.inspect(op.get_bind())
    if inspector.has_table("mobile_sessions"):
        # An interrupted DDL may have created the table; do not replace it.
        existing={c["name"] for c in inspector.get_columns("mobile_sessions")}
        expected={"jti","user_id","credential_fingerprint","expires_at","created_at"}
        if not expected<=existing:
            raise RuntimeError("Existing mobile_sessions schema mismatches migration.")
        names={i["name"] for i in inspector.get_indexes("mobile_sessions")}
    else:
        op.create_table("mobile_sessions",
            sa.Column("jti",sa.String(64),primary_key=True),
            sa.Column("user_id",user_id,sa.ForeignKey("users.id",ondelete="CASCADE"),nullable=False),
            sa.Column("credential_fingerprint",sa.String(64),nullable=False),
            sa.Column("expires_at",sa.DateTime(),nullable=False),
            sa.Column("created_at",sa.DateTime(),nullable=False))
        names=set()
    if "ix_mobile_sessions_user_id" not in names:
        op.create_index("ix_mobile_sessions_user_id","mobile_sessions",["user_id"])
    if "ix_mobile_sessions_expires_at" not in names:
        op.create_index("ix_mobile_sessions_expires_at","mobile_sessions",["expires_at"])

def downgrade():
    op.drop_table("mobile_sessions")
