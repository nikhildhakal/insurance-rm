<?php

namespace App\Swagger;

use OpenApi\Attributes as OA;

#[OA\Info(
    title: "Survey API",
    version: "1.0.0",
    description: "Survey API Documentation"
)]
#[OA\Server(
    url: "http://localhost:8000/api",
    description: "Local server"
)]
class SwaggerConfig {}
