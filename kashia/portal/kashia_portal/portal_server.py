from flask import Flask, render_template, request, redirect, session, url_for, flash
import os
from datetime import timedelta

from auth import (
    create_pending_subscriber,
    send_verification_code,
    verify_subscriber,
    authenticate,
)

app = Flask(__name__, template_folder="templates", static_folder="static")

app.secret_key = os.getenv("FLASK_SECRET_KEY", "dev-secret-key-change-me")
app.permanent_session_lifetime = timedelta(hours=12)

# --------- helpers ----------
def login_required(fn):
    from functools import wraps
    @wraps(fn)
    def wrapper(*args, **kwargs):
        if not session.get("logged_in"):
            flash("Please log in first.")
            return redirect(url_for("index"))
        return fn(*args, **kwargs)
    return wrapper

# --------- routes -----------
@app.route("/")
def index():
    return render_template("index.html")

# Registration form
@app.route("/register", methods=["GET"])
def register_form():
    return render_template("register.html")

# Registration submit
@app.route("/register", methods=["POST"])
def register_submit():
    username = request.form.get("username", "").strip()
    password = request.form.get("password", "")
    phone    = request.form.get("phone", "").strip()
    email    = request.form.get("email", "").strip()
    channel  = request.form.get("channel", "whatsapp")

    missing = []
    if not username: missing.append("username")
    if not password: missing.append("password")
    if not phone:    missing.append("phone")
    if not email:    missing.append("email")
    if missing:
        flash("Missing: " + ", ".join(missing))
        return redirect(url_for("register_form"))

    ok, result = create_pending_subscriber(username, password, phone, email)
    if not ok:
        flash(result)
        return redirect(url_for("register_form"))

    send_verification_code(
        phone=phone,
        email=email,
        code=result["verification_code"],
        channel=channel
    )

    session["pending_username"] = username
    flash("Verification code sent. Please enter it below.")
    return redirect(url_for("verify_form"))

# Verification page
@app.route("/verify", methods=["GET"])
def verify_form():
    if "pending_username" not in session:
        flash("No pending registration.")
        return redirect(url_for("index"))
    return render_template("verify.html",
                           username=session["pending_username"])

# Verification submit
@app.route("/verify", methods=["POST"])
def verify_submit():
    if "pending_username" not in session:
        flash("No pending registration.")
        return redirect(url_for("index"))

    username = session["pending_username"]
    code = request.form.get("code", "").strip()

    ok, msg = verify_subscriber(username, code)
    if not ok:
        flash(msg)
        return redirect(url_for("verify_form"))

    session.pop("pending_username", None)
    session["logged_in"] = True
    session["username"] = username
    flash("Registration complete!")
    return redirect(url_for("dashboard"))

# Login submit (top bar form posts here)
@app.route("/login", methods=["POST"])
def login_submit():
    username = request.form.get("username", "").strip()
    password = request.form.get("password", "")

    ok, msg, userinfo = authenticate(username, password)
    if not ok:
        flash(msg)
        return redirect(url_for("index"))

    session["logged_in"] = True
    session["username"] = userinfo["username"]
    session["user_id"]  = userinfo["id"]

    return redirect(url_for("dashboard"))

# Dashboard menu
@app.route("/dashboard", methods=["GET"])
@login_required
def dashboard():
    return render_template("dashboard.html",
                           username=session.get("username"))

# /app/ convenience redirect so we don't break existing link
@app.route("/app/", methods=["GET"])
@login_required
def app_redirect():
    return redirect(url_for("dashboard"))

# Logout
@app.route("/logout")
def logout():
    session.clear()
    flash("Logged out.")
    return redirect(url_for("index"))

if __name__ == "__main__":
    # IMPORTANT:
    # Run this on an internal port (e.g. 5001)
    # and point nginx location / to http://127.0.0.1:5001
    app.run(host="0.0.0.0", port=5001, debug=True)
