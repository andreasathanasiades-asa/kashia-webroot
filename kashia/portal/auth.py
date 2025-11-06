import random
import string
import bcrypt
from db import query_one, execute, execute_returning

def hash_password(plain_pw: str) -> str:
    return bcrypt.hashpw(plain_pw.encode("utf-8"), bcrypt.gensalt()).decode("utf-8")

def check_password(plain_pw: str, hashed_pw: str) -> bool:
    return bcrypt.checkpw(plain_pw.encode("utf-8"), hashed_pw.encode("utf-8"))

def generate_verification_code(length=6) -> str:
    return "".join(random.choices(string.digits, k=length))

def create_pending_subscriber(username, password, phone, email):
    existing = query_one(
        "SELECT id FROM subscribers WHERE username = %s",
        [username]
    )
    if existing:
        return (False, "Username already taken")

    code = generate_verification_code()

    row = execute_returning(
        '''
        INSERT INTO subscribers (username, password_hash, phone, email,
                                 is_verified, verification_code)
        VALUES (%s, %s, %s, %s, FALSE, %s)
        RETURNING id, verification_code;
        ''',
        [username, hash_password(password), phone, email, code]
    )

    return (True, row)

def send_verification_code(phone, email, code, channel="whatsapp"):
    # STUB: replace with WhatsApp or email sender.
    print(f"[DEBUG] Sending code {code} via {channel} to phone={phone} email={email}")

def verify_subscriber(username, code_entered):
    row = query_one(
        "SELECT id, verification_code FROM subscribers WHERE username = %s",
        [username]
    )
    if not row:
        return (False, "User not found")

    if row["verification_code"] != code_entered:
        return (False, "Wrong verification code")

    execute(
        '''
        UPDATE subscribers
           SET is_verified = TRUE,
               verification_code = NULL,
               updated_at = NOW()
         WHERE id = %s
        ''',
        [row["id"]]
    )
    return (True, "Verified")

def authenticate(username, password):
    row = query_one(
        "SELECT id, username, password_hash, is_verified "
        "FROM subscribers WHERE username = %s",
        [username]
    )
    if not row:
        return (False, "User not found", None)

    if not row["is_verified"]:
        return (False, "User not verified yet", None)

    if not check_password(password, row["password_hash"]):
        return (False, "Invalid password", None)

    return (True, "OK", {"id": row["id"], "username": row["username"]})
