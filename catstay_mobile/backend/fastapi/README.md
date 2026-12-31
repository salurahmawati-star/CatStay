# FastAPI CatStay v2
Mobile endpoints use FastAPI and SQLAlchemy, no reverse proxy. Tokens are JWTs (HS256, 7 days), revocable via mobile_sessions. Existing PHP bcrypt accounts can log in after logging out / clearing the old token. Filament sessions are separate. Photos and proof uploads use the same private files as Filament.
