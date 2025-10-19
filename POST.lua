-- POST.lua
wrk.method = "POST"
wrk.body   = "username=normaluser&password=password123"
wrk.headers["Content-Type"] = "application/x-www-form-urlencoded"