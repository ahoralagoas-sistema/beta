# Banco de dados

```mermaid
erDiagram
    TENANTS ||--o{ DOMAINS : possui
    TENANTS ||--o{ ROLES : define
    TENANTS ||--o{ MEMBERSHIPS : delimita
    USERS ||--o{ MEMBERSHIPS : integra
    ROLES ||--o{ MEMBERSHIPS : concede
    ROLES ||--o{ PERMISSION_ROLE : associa
    PERMISSIONS ||--o{ PERMISSION_ROLE : associa
```

Cada domínio é único. Cada par de usuário e tenant tem um vínculo. A FK `memberships(tenant_id, role_id)` referencia `roles(tenant_id, id)`. As migrations do Laravel também mantêm sessões, cache, filas e tokens de recuperação.
