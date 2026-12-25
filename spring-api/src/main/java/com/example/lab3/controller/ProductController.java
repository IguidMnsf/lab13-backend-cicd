package com.example.lab3.controller;

import com.example.lab3.dto.ProductRequest;
import com.example.lab3.dto.ProductResponse;
import com.example.lab3.dto.PriceRequest;
import com.example.lab3.service.ProductService;
import io.swagger.v3.oas.annotations.Operation;
import io.swagger.v3.oas.annotations.responses.ApiResponse;
import io.swagger.v3.oas.annotations.responses.ApiResponses;
import jakarta.validation.Valid;
import org.springframework.data.domain.Page;
import org.springframework.data.domain.PageRequest;
import org.springframework.data.domain.Sort;
import org.springframework.http.ResponseEntity;
import org.springframework.web.bind.annotation.*;

import java.net.URI;
import java.util.List;

@RestController
@RequestMapping("/api/products")
public class ProductController {

    private final ProductService productService;

    public ProductController(ProductService productService) {
        this.productService = productService;
    }

    @Operation(summary = "Creer un produit", description = "La categorie doit exister.")
    @ApiResponses({@ApiResponse(responseCode = "201", description = "Produit cree"),
            @ApiResponse(responseCode = "400", description = "Donnees invalides"),
            @ApiResponse(responseCode = "404", description = "Categorie introuvable"),
            @ApiResponse(responseCode = "409", description = "Nom deja utilise")})
    @PostMapping
    public ResponseEntity<ProductResponse> create(@Valid @RequestBody ProductRequest request) {
        ProductResponse created = productService.create(request);
        return ResponseEntity.created(URI.create("/api/products/" + created.id())).body(created);
    }

    @Operation(summary = "Lister les produits avec pagination")
    @GetMapping
    public Page<ProductResponse> list(
            @RequestParam(defaultValue = "0") int page,
            @RequestParam(defaultValue = "10") int size,
            @RequestParam(defaultValue = "id") String sort,
            @RequestParam(defaultValue = "asc") String direction
    ) {
        if (page < 0 || size < 1 || size > 100) {
            throw new IllegalArgumentException("page doit être >= 0 et size doit être compris entre 1 et 100");
        }
        Sort.Direction sortDirection = Sort.Direction.fromString(direction);
        return productService.findAll(PageRequest.of(page, size, Sort.by(sortDirection, sort)));
    }

    @Operation(summary = "Rechercher des produits par nom")
    @GetMapping("/search")
    public List<ProductResponse> search(@RequestParam String name) {
        return productService.searchByName(name);
    }

    @Operation(summary = "Consulter un produit")
    @ApiResponses({@ApiResponse(responseCode = "200", description = "Produit trouve"),
            @ApiResponse(responseCode = "404", description = "Produit introuvable")})
    @GetMapping("/{id}")
    public ProductResponse get(@PathVariable Long id) {
        return productService.getById(id);
    }

    @Operation(summary = "Modifier un produit")
    @PutMapping("/{id}")
    public ProductResponse update(@PathVariable Long id, @Valid @RequestBody ProductRequest request) {
        return productService.update(id, request);
    }

    @Operation(summary = "Modifier uniquement le prix")
    @ApiResponses({@ApiResponse(responseCode = "200", description = "Prix modifie"),
            @ApiResponse(responseCode = "400", description = "Prix invalide"),
            @ApiResponse(responseCode = "404", description = "Produit introuvable")})
    @PatchMapping("/{id}/price")
    public ProductResponse updatePrice(@PathVariable Long id, @Valid @RequestBody PriceRequest request) {
        return productService.updatePrice(id, request.price());
    }

    @Operation(summary = "Supprimer un produit")
    @DeleteMapping("/{id}")
    public ResponseEntity<Void> delete(@PathVariable Long id) {
        productService.delete(id);
        return ResponseEntity.noContent().build();
    }
}
