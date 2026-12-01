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

`audit_logs` registra eventos de identidade e mudanças administrativas com IDs de referência e timestamp UTC. `platform_admins` concede acesso à administração da plataforma de forma independente dos papéis por tenant. A configuração básica de nome e descrição fica em `tenants`.
