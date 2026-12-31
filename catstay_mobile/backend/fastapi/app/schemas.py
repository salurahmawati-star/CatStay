from datetime import date
from typing import Annotated, Literal
from pydantic import BaseModel, Field, EmailStr, StringConstraints, field_validator
def string(n):
    return Annotated[str,StringConstraints(strip_whitespace=True,min_length=1,max_length=n)]
Phone = Annotated[str,StringConstraints(strip_whitespace=True,pattern=r'^\+?[0-9]{10,15}$')]
Password = Annotated[str,Field(min_length=8,max_length=72)]
class Login(BaseModel):
    email: EmailStr
    password: str = Field(min_length=1,max_length=1024)
class Register(BaseModel):
    name: string(255)
    email: EmailStr
    phone: Phone
    password: Password
    password_confirmation: str
class Profile(BaseModel):
    name: string(255)
    email: EmailStr
    phone: Phone
    address: string(1000)
class PasswordChange(BaseModel):
    current_password: str
    password: Password
    password_confirmation: str
class Cat(BaseModel):
    name: string(100)
    breed: string(100)
    age: string(50)
    gender: Literal["Jantan","Betina"]
    notes: str | None = Field(None,max_length=1000)
class Booking(BaseModel):
    cat_id: int = Field(gt=0)
    room_id: int = Field(gt=0)
    check_in: date
    check_out: date
    additional_services: list[Annotated[int,Field(gt=0)]] | None = Field(default_factory=list,max_length=100)
    notes: str | None = Field(None,max_length=1000)
class Payment(BaseModel):
    payment_method: Literal["bank_transfer","e_wallet","cash"]
class Verify(BaseModel):
    status: Literal["verified","rejected"]
    notes: str | None = Field(None,max_length=1000)
class Report(BaseModel):
    report_date: date
    health: string(255)
    food: string(255)
    drink: string(255)
    activity: string(255)
    cleanliness: string(255)
    notes: str | None = Field(None,max_length=1000)
