export interface Customer {
    id: number;
    name: string;
    tax_id: string | null;
    contact_name: string | null;
    email: string | null;
    phone: string | null;
    notes: string | null;
    licenses_count?: number;
}

export type LicenseStatus = 'active' | 'expired' | 'suspended' | 'revoked';

export interface Activation {
    id: number;
    fingerprint: string;
    hostname: string | null;
    version: string | null;
    agents: number | null;
    ip: string | null;
    activated_at: string;
    last_seen_at: string | null;
    released_at: string | null;
}

export interface License {
    id: number;
    code: string;
    customer_id: number;
    customer?: Pick<Customer, 'id' | 'name'> & Partial<Customer>;
    license_key: string;
    product: string;
    plan: string;
    max_agents: number | null;
    features: string[] | null;
    expires_at: string | null;
    lease_days: number;
    max_activations: number;
    status: 'active' | 'suspended' | 'revoked';
    effective_status: LicenseStatus;
    notes: string | null;
    created_at: string;
    activations?: Activation[];
    active_activations_count?: number;
}

export interface LicenseEvent {
    id: number;
    license_id: number;
    type: string;
    message: string;
    fingerprint: string | null;
    hostname: string | null;
    ip: string | null;
    created_at: string;
    user?: { id: number; name: string } | null;
    license?: { id: number; customer?: { id: number; name: string } } | null;
}

export interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: { url: string | null; label: string; active: boolean }[];
}
