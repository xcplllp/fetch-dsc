<?php
// The old web installer is disabled: it was open to anyone, referred to settings that no longer exist and could create
// databases and admin users. Set up with .env instead (see .env.example and SECURITY.md).
http_response_code(404);
exit;
