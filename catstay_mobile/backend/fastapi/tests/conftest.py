import os
import tempfile
from pathlib import Path

# Test database is isolated from the real MariaDB even inside Compose.
tmp=tempfile.TemporaryDirectory()
os.environ["DATABASE_URL"]="sqlite:///"+str(Path(tmp.name)/"catstay-test.sqlite")
os.environ["JWT_SECRET"]="test-only-key-please-never-use-in-production-123456"
os.environ["STORAGE_ROOT"]=str(Path(tmp.name)/"files")
