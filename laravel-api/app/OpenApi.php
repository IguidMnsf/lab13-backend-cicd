<?php

namespace App;

use OpenApi\Attributes as OA;

#[OA\Info(title: 'Product API - Laravel', version: '1.0')]
#[OA\SecurityScheme(securityScheme: 'bearerAuth', type: 'http', scheme: 'bearer')]
#[OA\Schema(schema: 'ProductInput', required: ['name', 'price', 'quantity'], properties: [
    new OA\Property(property: 'name', type: 'string', maxLength: 255),
    new OA\Property(property: 'description', type: 'string', nullable: true),
    new OA\Property(property: 'price', type: 'number', minimum: 0),
    new OA\Property(property: 'quantity', type: 'integer', minimum: 0),
    new OA\Property(property: 'category_id', type: 'integer', nullable: true),
])]
#[OA\Schema(schema: 'Product', properties: [
    new OA\Property(property: 'id', type: 'integer'),
    new OA\Property(property: 'name', type: 'string'),
    new OA\Property(property: 'description', type: 'string', nullable: true),
    new OA\Property(property: 'price', type: 'string', example: '79.99'),
    new OA\Property(property: 'quantity', type: 'integer'),
    new OA\Property(property: 'category_id', type: 'integer', nullable: true),
    new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
])]
class OpenApi {}
