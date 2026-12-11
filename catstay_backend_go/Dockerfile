FROM golang:1.24-bookworm AS builder

WORKDIR /app

COPY go.mod ./
COPY main.go ./

RUN CGO_ENABLED=0 GOOS=linux go build -o catstay-go .

FROM debian:bookworm-slim

WORKDIR /app

COPY --from=builder /app/catstay-go /app/catstay-go

USER 10001:10001

EXPOSE 8002

CMD ["/app/catstay-go"]