FROM rust:1.85-bookworm AS builder

WORKDIR /app

COPY Cargo.toml Cargo.lock ./
COPY src ./src

RUN cargo build --release --locked

FROM debian:bookworm-slim

WORKDIR /app

COPY --from=builder /app/target/release/catstay_backend_rust /app/catstay_backend_rust

USER 10001:10001

EXPOSE 8001

CMD ["/app/catstay_backend_rust"]