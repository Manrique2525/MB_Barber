export interface DuplicateCandidate {
    public_id: string;
    full_name: string;
    signals: string[];
}

export interface FlashMessages {
    success?: string | null;
    error?: string | null;
    duplicateCandidates?: DuplicateCandidate[] | null;
}

export interface AuthUser {
    name: string;
    email: string;
}

export interface CustomerAuthUser {
    name: string;
    email: string;
}

export interface RoleInfo {
    name: string;
    slug: string;
}

export interface TenantInfo {
    public_id: string;
    name: string;
    slug: string;
    currency_code: string;
    currency_scale: number;
}

export interface OwnBarberInfo {
    available: boolean;
    public_id?: string;
    display_name: string;
}

export interface SharedProps {
    appName: string;
    url: string;
    flash: FlashMessages;
    auth: AuthUser | null;
    customerAuth?: CustomerAuthUser | null;
    tenant: TenantInfo | null;
    role: RoleInfo | null;
    own_barber: OwnBarberInfo | null;
    permissions: string[];
    canViewSystemStatus: boolean;
    [key: string]: unknown;
}

export type AppPageProps<T = Record<string, never>> = SharedProps & T;

export interface PlatformAuthUser {
    name: string;
    email: string;
    role: string;
    permissions: string[];
}

export interface PlatformSharedProps {
    appName: string;
    url: string;
    csrfToken: string;
    platformAuth: PlatformAuthUser | null;
    flash: FlashMessages;
    errors: Record<string, string>;
    [key: string]: unknown;
}

export type PlatformPageProps<T = Record<string, never>> = PlatformSharedProps & T;

export interface PlatformLoginProps extends PlatformSharedProps {
    status?: string | null;
}

export type PlatformDashboardMetricKey =
    | 'organizations_total'
    | 'organizations_active'
    | 'organizations_inactive'
    | 'branches_total'
    | 'platform_admins_total'
    | 'audit_events_total';

export interface PlatformDashboardMetric {
    key: PlatformDashboardMetricKey;
    label: string;
    value: number;
    description: string;
}

export type PlatformDashboardCatalogMetricKey =
    | 'plans_total'
    | 'plans_available'
    | 'plans_discontinued'
    | 'plan_versions_published'
    | 'plan_versions_discontinued';

export interface PlatformDashboardCatalogMetric {
    key: PlatformDashboardCatalogMetricKey;
    label: string;
    value: number;
    description: string;
}

export interface PlatformDashboardCatalogDistribution {
    key: string;
    label: string;
    value: number;
}

export interface PlatformDashboardCatalogPricing {
    free: number;
    paid: number;
    without_valid_prices: number;
}

export interface PlatformDashboardCatalog {
    metrics: PlatformDashboardCatalogMetric[];
    billing_periods: PlatformDashboardCatalogDistribution[];
    pricing: PlatformDashboardCatalogPricing;
    recent_events: PlatformDashboardRecentEvent[];
}

export interface PlatformDashboardRecentEvent {
    created_at: string | null;
    action: string;
    action_label: string;
    result: string;
    result_label: string;
    actor_name: string | null;
    actor_role: string | null;
    entity_type_label: string | null;
}

export interface PlatformDashboardRecentOrganization {
    public_id: string;
    name: string;
    slug: string;
    is_active: boolean;
    created_at: string | null;
}

export interface PlatformDashboardMetrics {
    time_zone: string;
    generated_at: string;
    metrics: PlatformDashboardMetric[];
    catalog: PlatformDashboardCatalog | null;
    recent_events: PlatformDashboardRecentEvent[];
    recent_organizations: PlatformDashboardRecentOrganization[];
}

export interface PlatformDashboardProps extends PlatformSharedProps {
    platform: {
        role: string;
        permissions: string[];
        request_id: string;
    };
    metrics: PlatformDashboardMetrics;
}

export interface StackInfo {
    backend: string;
    runtime: string;
    frontend: string;
    styling: string;
    database: string;
}

export interface WelcomeProps extends SharedProps {
    stack: StackInfo;
}

export type CheckState = 'ok' | 'error';

export interface StatusCheck {
    label: string;
    value: string;
    state: CheckState;
}

export interface EnvironmentInfo {
    app: string;
    environment: string;
    php: string;
    laravel: string;
    databaseTarget: string;
    databaseConnection: string;
    databaseStatus: string;
    migrations: string;
    databaseOk: boolean;
    migrationsOk: boolean;
}

export interface SystemStatusProps extends SharedProps {
    environment: EnvironmentInfo;
    checks: StatusCheck[];
}

export interface ErrorPageProps extends SharedProps {
    status: number;
}

export interface LoginProps extends SharedProps {
    status?: string | null;
}

export interface TenantOption {
    id: number;
    public_id: string;
    name: string;
    slug: string;
    role: string;
}

export interface SelectTenantProps extends SharedProps {
    tenants: TenantOption[];
    user: AuthUser;
}

export interface DashboardCardAction {
    label: string;
    href: string;
}

export interface DashboardCard {
    key: string;
    label: string;
    status: 'ready' | 'empty' | 'pending_module';
    value: number | null;
    description: string;
    empty_title: string;
    empty_description: string;
    action: DashboardCardAction | null;
}

export interface DashboardActivityItem {
    action: string;
    module: string;
    result: string;
    summary: string;
    created_at: string | null;
}

export interface DashboardProps extends SharedProps {
    cards: DashboardCard[];
    highlights: {
        branches: number;
        active_members: number;
    };
    recent_activity: DashboardActivityItem[];
    recent_activity_status: 'ready' | 'empty' | 'unavailable';
    can_view_audit: boolean;
}

export interface Paginated<T> {
    current_page: number;
    data: T[];
    from: number | null;
    last_page: number;
    per_page: number;
    to: number | null;
    total: number;
}

export type PlatformOrganizationStatus = 'all' | 'active' | 'inactive';

export type PlatformOrganizationSort = 'created_at' | 'name' | 'status' | 'branches_count';

export interface PlatformOrganizationRecord {
    public_id: string;
    name: string;
    slug: string;
    is_active: boolean;
    created_at: string | null;
    branches_count: number;
}

export interface PlatformOrganizationsProps extends PlatformSharedProps {
    organizations: Paginated<PlatformOrganizationRecord>;
    filters: {
        q: string;
        status: PlatformOrganizationStatus;
        sort: PlatformOrganizationSort;
        direction: 'asc' | 'desc';
        per_page: number;
    };
    options: {
        statuses: Array<{ value: PlatformOrganizationStatus; label: string }>;
        sorts: Array<{ value: PlatformOrganizationSort; label: string }>;
        per_page: number[];
    };
}

export interface PlatformOrganizationOwner {
    available: boolean;
    name: string | null;
    email: string | null;
    reason: string | null;
}

export interface PlatformOrganizationBranchRecord {
    public_id: string;
    name: string;
    is_active: boolean;
}

export interface PlatformOrganizationDetail {
    public_id: string;
    name: string;
    slug: string;
    is_active: boolean;
    created_at: string | null;
    updated_at: string | null;
    owner: PlatformOrganizationOwner;
    branches_count: number;
    members_count: number;
    branches: PlatformOrganizationBranchRecord[];
}

export interface PlatformOrganizationShowProps extends PlatformSharedProps {
    organization: PlatformOrganizationDetail;
}

export type PlatformAdminStatus = 'all' | 'active' | 'suspended' | 'revoked';

export type PlatformAdminSort = 'created_at' | 'name' | 'role' | 'status';

export interface PlatformAdminRecord {
    reference: string;
    name: string;
    email: string;
    role: string;
    status: string;
    status_label: string;
    created_at: string | null;
}

export interface PlatformAdminPermission {
    slug: string;
    name: string;
    description: string;
}

export interface PlatformAdminDetail {
    reference: string;
    name: string;
    email: string;
    role: string;
    status: string;
    status_label: string;
    created_at: string | null;
    updated_at: string | null;
    permissions: PlatformAdminPermission[];
}

export interface PlatformAdminFilters {
    q: string;
    status: PlatformAdminStatus;
    role: string;
    sort: PlatformAdminSort;
    direction: 'asc' | 'desc';
    per_page: number;
}

export interface PlatformAdminsProps extends PlatformSharedProps {
    admins: Paginated<PlatformAdminRecord>;
    filters: PlatformAdminFilters;
    options: {
        statuses: Array<{ value: string; label: string }>;
        roles: Array<{ value: string; label: string }>;
        sorts: Array<{ value: PlatformAdminSort; label: string }>;
        per_page: number[];
    };
}

export interface PlatformAdminShowProps extends PlatformSharedProps {
    admin: PlatformAdminDetail;
}

export interface PlatformAuditDetail {
    label: string;
    value: string;
    source: string;
}

export interface PlatformAuditRecord {
    created_at: string | null;
    action: string;
    action_label: string;
    module: string | null;
    module_label: string | null;
    result: string;
    result_label: string;
    actor: {
        name: string | null;
        role: string | null;
    };
    entity_type: string | null;
    entity_type_label: string | null;
    entity_id: string | null;
    details: PlatformAuditDetail[];
}

export interface PlatformAuditFilters {
    action: string;
    module: string;
    result: string;
    actor: string;
    entity_type: string;
    organization: string;
    date_from: string | null;
    date_to: string | null;
    per_page: number;
}

export interface PlatformAuditProps extends PlatformSharedProps {
    events: Paginated<PlatformAuditRecord>;
    filters: PlatformAuditFilters;
    options: {
        actions: Array<{ value: string; label: string }>;
        modules: Array<{ value: string; label: string }>;
        results: Array<{ value: string; label: string }>;
        actors: Array<{ value: string; label: string }>;
        resources: Array<{ value: string; label: string }>;
        per_page: number[];
    };
}

export type PlatformPlanStatusFilter = 'all' | 'draft' | 'published' | 'discontinued' | 'archived';

export type PlatformPlanSort = 'created_at' | 'name' | 'key' | 'status' | 'versions_count';

export interface PlatformPlanRecord {
    public_id: string;
    key: string;
    name: string;
    description: string | null;
    status: 'draft' | 'active' | 'discontinued' | 'archived';
    status_label: string;
    versions_count: number;
    published_versions_count: number;
    created_at: string | null;
}

export interface PlatformPlansProps extends PlatformSharedProps {
    plans: Paginated<PlatformPlanRecord>;
    filters: {
        q: string;
        status: PlatformPlanStatusFilter;
        sort: PlatformPlanSort;
        direction: 'asc' | 'desc';
        per_page: number;
    };
    options: {
        statuses: Array<{ value: PlatformPlanStatusFilter; label: string }>;
        sorts: Array<{ value: PlatformPlanSort; label: string }>;
        per_page: number[];
    };
}

export type PlatformPlanBillingPeriod = 'monthly' | 'annual';

export type PlatformPlanEnforcement = 'hard' | 'soft';

export interface PlatformPlanLimitRecord {
    public_id: string;
    feature_key: string;
    feature_label: string;
    limit_value: number;
    limit_unit: string;
    enforcement: PlatformPlanEnforcement;
    enforcement_label: string;
}

export interface PlatformPlanCommercialSnapshot {
    currency_code: string | null;
    monthly_price_minor: number | null;
    annual_price_minor: number | null;
    monthly_price: string | null;
    annual_price: string | null;
    monthly_price_display: string | null;
    annual_price_display: string | null;
    billing_period: PlatformPlanBillingPeriod | null;
    billing_period_label: string | null;
    limits: PlatformPlanLimitRecord[];
}

export interface PlatformPlanCommercialOption {
    value: string;
    label: string;
    unit?: string;
    enforcement?: PlatformPlanEnforcement;
}

export interface PlatformPlanCommercialOptions {
    currency_code: string;
    billing_periods: PlatformPlanCommercialOption[];
    limits: PlatformPlanCommercialOption[];
}

export interface PlatformPlanPublishedVersion {
    public_id: string;
    version: number;
    summary: string;
    published_at: string | null;
    scope: string | null;
    scope_label: string | null;
    status_label: string;
    commercial: PlatformPlanCommercialSnapshot;
}

export interface PlatformPlanDetail {
    public_id: string;
    key: string;
    name: string;
    description: string | null;
    status: 'draft' | 'active' | 'discontinued' | 'archived';
    status_label: string;
    versions_count: number;
    published_version: PlatformPlanPublishedVersion | null;
    created_at: string | null;
    updated_at: string | null;
}

export interface PlatformPlanChangeApplication {
    public_id: string;
    scope: string;
    scope_label: string;
    effective_at: string | null;
    notes: string;
    created_at: string | null;
}

export interface PlatformPlanVersionRecord {
    public_id: string;
    version: number;
    label: string;
    summary: string;
    notes: string | null;
    status: 'draft' | 'published' | 'discontinued';
    status_label: string;
    is_current: boolean;
    published_at: string | null;
    scope: string | null;
    scope_label: string | null;
    commercial: PlatformPlanCommercialSnapshot;
    created_at: string | null;
    applications: PlatformPlanChangeApplication[];
}

export interface PlatformPlanShowProps extends PlatformSharedProps {
    plan: PlatformPlanDetail;
    versions: PlatformPlanVersionRecord[];
}

export type PlatformPlanComparisonChange = 'added' | 'removed' | 'modified' | 'unchanged';

export interface PlatformPlanComparisonRow {
    label: string;
    from: string | null;
    to: string | null;
    from_display: string;
    to_display: string;
    format: 'text' | 'date';
    change: PlatformPlanComparisonChange;
    change_label: string;
}

export interface PlatformPlanComparisonLimitRow extends PlatformPlanComparisonRow {
    feature_key: string;
}

export interface PlatformPlanComparisonGroup {
    label: string;
    rows: PlatformPlanComparisonRow[];
}

export interface PlatformPlanVersionComparisonSummary {
    added: number;
    removed: number;
    modified: number;
    unchanged: number;
    total_changes: number;
}

export interface PlatformPlanVersionComparisonVersion {
    public_id: string;
    version: number;
    label: string;
    summary: string;
    status_label: string;
    published_at: string | null;
    scope_label: string | null;
}

export interface PlatformPlanVersionComparison {
    from: PlatformPlanVersionComparisonVersion;
    to: PlatformPlanVersionComparisonVersion;
    summary: PlatformPlanVersionComparisonSummary;
    field_groups: PlatformPlanComparisonGroup[];
    limit_changes: PlatformPlanComparisonLimitRow[];
}

export interface PlatformPlanVersionCompareProps extends PlatformSharedProps {
    plan: PlatformPlanDetail;
    comparison: PlatformPlanVersionComparison;
}

export interface PlatformPlanFormProps extends PlatformSharedProps {
    plan?: PlatformPlanDetail;
}

export interface PlatformPlanEditProps extends PlatformSharedProps {
    plan: PlatformPlanDetail;
}

export interface PlatformPlanVersionFormProps extends PlatformSharedProps {
    plan: PlatformPlanDetail;
    commercial: PlatformPlanCommercialOptions;
}

export interface PlatformPlanPublishScope {
    value: string;
    label: string;
    description: string;
}

export interface PlatformPlanVersionPublishProps extends PlatformSharedProps {
    plan: PlatformPlanDetail;
    version: {
        public_id: string;
        version: number;
        label: string;
        summary: string;
        notes: string | null;
        status: 'draft' | 'published';
        commercial: PlatformPlanCommercialSnapshot;
    };
    scopes: PlatformPlanPublishScope[];
}

export interface PlatformPlanDiscontinueProps extends PlatformSharedProps {
    plan: PlatformPlanDetail;
}

export interface PlatformPlanVersionDiscontinueProps extends PlatformSharedProps {
    plan: PlatformPlanDetail;
    version: {
        public_id: string;
        version: number;
        label: string;
        summary: string;
        notes: string | null;
        status: 'published' | 'discontinued';
        commercial: PlatformPlanCommercialSnapshot;
    };
}

export interface BranchOrganizationSummary {
    name: string | null;
    timezone: string | null;
}

export type BranchTimezoneOrigin = 'own' | 'inherited' | 'unavailable';

export type BranchTimezoneStatus = 'valid' | 'invalid' | 'unavailable';

export interface BranchRecord {
    public_id: string;
    name: string;
    address: string | null;
    phone: string | null;
    organization: BranchOrganizationSummary;
    timezone: string | null;
    timezone_effective: string | null;
    timezone_origin: BranchTimezoneOrigin;
    timezone_origin_label: string;
    timezone_status: BranchTimezoneStatus;
    timezone_message: string | null;
    is_active: boolean;
    created_at: string | null;
}

export interface CustomerRecord {
    public_id: string;
    first_name: string;
    last_name: string;
    full_name: string;
    email: string | null;
    phone: string | null;
    notes: string | null;
    is_active: boolean;
    user_id: number | null;
    user: AuthUser | null;
    is_merged: boolean;
    has_loyalty_card: boolean;
    created_at: string | null;
}

export interface CustomerProfileRecord {
    public_id: string;
    full_name: string;
    email: string | null;
    phone: string | null;
    notes: string | null;
    is_active: boolean;
    created_at: string | null;
    user: AuthUser | null;
    merged_profile_count: number;
    has_loyalty_card: boolean | null;
}

export interface CustomerProfileAccess {
    base_permission: string;
    loyalty_permission: string;
    loyalty_visible: boolean;
    branch_restrictions: string;
    data_scope: string;
    timezone: string;
}

export interface CustomerProfileMoment {
    label: string;
    date: string;
    time: string;
    branch: string | null;
    timezone: string;
}

export interface CustomerProfileRanking {
    name: string | null;
    public_id: string | null;
    count: number;
    ambiguous: boolean;
}

export interface CustomerProfileServiceRanking {
    name: string;
    count: number;
}

export interface CustomerProfileVisits {
    total_appointments: number;
    completed: number;
    pending: number;
    confirmed: number;
    checked_in: number;
    in_service: number;
    cancelled: number;
    no_show: number;
    last_visit: CustomerProfileMoment | null;
    next_appointment: CustomerProfileMoment | null;
    average_days_between_visits: number | null;
    frequency: string;
    recency_days: number | null;
    favorite_barber: CustomerProfileRanking | null;
    most_visited_branch: CustomerProfileRanking | null;
    most_requested_services: CustomerProfileServiceRanking[];
}

export interface CustomerProfileServiceRecord {
    key: string;
    date: string;
    time: string;
    service: string;
    branch: string | null;
    barber: string | null;
    catalog_price: string;
    price_notice: string;
}

export interface CustomerProfileUnavailableMetric {
    key: string;
    label: string;
    reason: string;
}

export interface CustomerProfileCommercial {
    available: boolean;
    currency: { code: string; scale: number };
    notice: string;
    metrics: {
        completed_sales: number | null;
        sales_total: string | null;
        average_ticket: string | null;
        last_purchases: unknown[];
        discounts: string | null;
        refunds: string | null;
    };
    unavailable_metrics: CustomerProfileUnavailableMetric[];
}

export interface CustomerProfileLoyalty {
    available: boolean;
    status: string;
    program: { name: string; active: boolean } | null;
    summary: CustomerLoyaltySummary | null;
    history: Paginated<CustomerLoyaltyMovement>;
    notice: string;
}

export interface CustomerProfileTimelineEvent {
    key: string;
    type: 'cita' | 'servicio' | 'lealtad';
    date: string;
    time: string;
    description: string;
    status: string;
    points: { credited: number; debited: number } | null;
}

export interface CustomerProfileFilters {
    branch: string | null;
    page: number;
    services_page: number;
    events_page: number;
    loyalty_page: number;
}

export interface CustomerProfileOperation {
    key: string;
    group: string;
    label: string;
    description: string;
    kind: 'link' | 'tab' | 'unavailable';
    href: string | null;
    tab: 'visitas' | 'lealtad' | null;
    method: 'GET' | null;
    enabled: boolean;
    reason: string | null;
}

export interface CustomerProfileOperations {
    customer_public_id: string;
    branch_filter: string | null;
    data_scope: string;
    actions: CustomerProfileOperation[];
}

export interface CustomerProfileProps extends SharedProps {
    profile: {
        customer: CustomerProfileRecord;
        access: CustomerProfileAccess;
        visits: CustomerProfileVisits;
        services: Paginated<CustomerProfileServiceRecord>;
        commercial: CustomerProfileCommercial;
        loyalty: CustomerProfileLoyalty;
        timeline: Paginated<CustomerProfileTimelineEvent>;
        filters: CustomerProfileFilters;
        operations: CustomerProfileOperations;
    };
}

export interface LoyaltyCardRecord {
    public_id: string;
    token_hint: string;
    issued_at: string | null;
    rotated_at: string | null;
    merged_customer_count: number;
}

export interface LoyaltyProgramRecord {
    public_id: string;
    name: string;
    code: string;
    description: string | null;
    is_active: boolean;
    accounts_count: number;
    cards_count: number;
    ledger_entries_count: number;
    created_at: string | null;
    updated_at: string | null;
}

export interface LoyaltyProgramFilters {
    q: string;
    status: 'all' | 'active' | 'inactive';
    per_page: number;
}

export interface LoyaltyProgramSummary {
    total: number;
    active: number;
    inactive: number;
    with_accounts: number;
}

export interface LoyaltyProgramHistoryRecord {
    action: string;
    action_label: string;
    result: string;
    user: string | null;
    created_at: string | null;
}

export interface CustomerDuplicateRecord extends DuplicateCandidate {
    has_global_account: boolean;
    has_loyalty_card: boolean;
    appointments_count: number;
}

export interface ServiceRecord {
    public_id: string;
    name: string;
    description: string | null;
    duration_minutes: number;
    buffer_before_minutes: number;
    buffer_after_minutes: number;
    price: string;
    price_display: string;
    tax_included: boolean;
    is_active: boolean;
    created_at: string | null;
    updated_at: string | null;
}

export interface ServiceFilters {
    q: string;
    status: 'all' | 'active' | 'inactive';
    per_page: number;
}

export interface ServiceCatalogSummary {
    total: number;
    active: number;
    inactive: number;
}

export interface SlugRecord {
    slug: string;
    state: string;
    retired_at: string | null;
    created_at: string | null;
}

export interface BranchesIndexProps extends SharedProps {
    branches: Paginated<BranchRecord>;
}

export interface BranchCreateProps extends SharedProps {
    organization: BranchOrganizationSummary;
}

export interface BranchEditProps extends SharedProps {
    branch: BranchRecord;
    organization: BranchOrganizationSummary;
}

export interface CustomersIndexProps extends SharedProps {
    customers: Paginated<CustomerRecord>;
    filters: { q: string };
}

export interface CustomerEditProps extends SharedProps {
    customer: CustomerRecord;
}

export interface CustomerDuplicatesProps extends SharedProps {
    source: {
        public_id: string;
        full_name: string;
    };
    candidates: CustomerDuplicateRecord[];
    canMerge: boolean;
    blockedNotice: string;
}

export interface LoyaltyCardProps extends SharedProps {
    customer: {
        public_id: string;
        full_name: string;
    };
    card: LoyaltyCardRecord | null;
    token: string | null;
    loyaltyPending: string;
}

export interface LoyaltyProgramsIndexProps extends SharedProps {
    programs: Paginated<LoyaltyProgramRecord>;
    filters: LoyaltyProgramFilters;
    summary: LoyaltyProgramSummary;
    available: boolean;
}

export type LoyaltyProgramCreateProps = SharedProps;

export interface LoyaltyProgramEditProps extends SharedProps {
    program: LoyaltyProgramRecord;
}

export interface LoyaltyProgramShowProps extends SharedProps {
    program: LoyaltyProgramRecord;
    history: LoyaltyProgramHistoryRecord[];
    can_update: boolean;
}

export interface CustomerLoginProps extends SharedProps {
    status?: string | null;
}

export interface CustomerDashboardProps extends SharedProps {
    profiles: Array<{
        tenant: {
            name: string;
            slug: string;
        };
        customer_public_id: string;
        full_name: string;
        has_loyalty_card: boolean;
    }>;
    accountNotice: string;
}

export type CustomerLoyaltyStatus =
    'ready' | 'no_card' | 'no_account' | 'program_inactive' | 'unavailable';

export interface CustomerLoyaltySummary {
    available_points: number;
    expiring_points: number;
    nearest_expiration_date: string | null;
    historical_points: number;
    expired_points: number;
    reverted_points: number;
}

export interface CustomerLoyaltyMovement {
    date: string;
    type: string;
    description: string;
    credited_points: number;
    debited_points: number;
    status: string;
}

export interface CustomerLoyaltyPayload {
    status: CustomerLoyaltyStatus;
    program: {
        name: string;
        active: boolean;
    } | null;
    summary: CustomerLoyaltySummary | null;
    history: Paginated<CustomerLoyaltyMovement>;
    notice: string;
}

export type LoyaltyOperationsStatus = 'active' | 'inactive' | 'no_account' | 'unavailable';

export type LoyaltyOperationsLotState = 'upcoming' | 'due' | 'expired' | 'closed' | 'no_expiry';

export interface LoyaltyOperationsFilters {
    q: string;
    program: string;
    status: 'all' | LoyaltyOperationsStatus;
    per_page: number;
}

export interface LoyaltyOperationsAccountFilters {
    movement: 'all' | 'earn' | 'reverse' | 'expire' | 'adjustment';
    lot: 'all' | LoyaltyOperationsLotState;
    date_from: string | null;
    date_to: string | null;
    per_page: number;
}

export interface LoyaltyOperationsOption {
    value: string;
    label: string;
}

export interface LoyaltyOperationsSummary {
    cards: number;
    accounts: number;
    cards_without_account: number;
    programs: number;
    active_programs: number;
    accounts_with_points: number;
    unavailable_accounts: number;
    available_points: number;
    expiring_points: number;
    lots_upcoming: number;
    lots_expired: number;
}

export interface LoyaltyOperationsAccountRecord {
    account_public_id: string | null;
    card_public_id: string;
    customer_public_id: string;
    customer_name: string;
    customer_active: boolean;
    token_hint: string;
    program: {
        name: string;
        active: boolean;
    } | null;
    status: LoyaltyOperationsStatus;
    status_label: string;
    summary: CustomerLoyaltySummary | null;
    consistent: boolean | null;
}

export interface LoyaltyOperationsLotRecord {
    status: string;
    status_label: string;
    expiry_state: LoyaltyOperationsLotState;
    expiry_label: string;
    original_points: number;
    remaining_points: number;
    earned_at: string | null;
    expires_at: string | null;
    closed_at: string | null;
}

export interface LoyaltyOperationsAccountDetail {
    public_id: string;
    customer_public_id: string;
    customer_name: string;
    customer_active: boolean;
    token_hint: string;
    program: {
        name: string;
        code: string;
        active: boolean;
    } | null;
    status: LoyaltyOperationsStatus;
    status_label: string;
    consistent: boolean;
}

export interface LoyaltyOperationsIndexProps extends SharedProps {
    available: boolean;
    filters: LoyaltyOperationsFilters;
    summary: LoyaltyOperationsSummary;
    accounts: Paginated<LoyaltyOperationsAccountRecord>;
    options: {
        programs: LoyaltyOperationsOption[];
        statuses: LoyaltyOperationsOption[];
        per_page: number[];
    };
    notice: string;
}

export interface LoyaltyOperationsShowProps extends SharedProps {
    available: boolean;
    filters: LoyaltyOperationsAccountFilters;
    account: LoyaltyOperationsAccountDetail;
    summary: CustomerLoyaltySummary | null;
    history: Paginated<CustomerLoyaltyMovement>;
    lots: Paginated<LoyaltyOperationsLotRecord>;
    options: {
        programs: LoyaltyOperationsOption[];
        statuses: LoyaltyOperationsOption[];
        per_page: number[];
        movements: LoyaltyOperationsOption[];
        lot_states: LoyaltyOperationsOption[];
    };
    notice: string;
}

export type LoyaltyAnalyticsGranularity = 'day' | 'week' | 'month';

export interface LoyaltyAnalyticsFilters {
    date_from: string;
    date_to: string;
    program: string;
    movement: 'all' | 'earn' | 'reverse' | 'expire' | 'adjustment';
    status: 'all' | 'active' | 'inactive';
    per_page: number;
}

export type LoyaltyAnalyticsExportReport =
    'summary' | 'account_balances' | 'movements' | 'expirations' | 'programs' | 'series' | 'all';

export type LoyaltyAnalyticsExportFormat = 'csv' | 'xlsx';

export interface LoyaltyAnalyticsExportOption {
    value: LoyaltyAnalyticsExportReport;
    label: string;
    description: string;
    formats: LoyaltyAnalyticsExportFormat[];
}

export interface LoyaltyAnalyticsKpis {
    accounts: number;
    accounts_with_activity: number;
    accounts_without_activity: number;
    available_points: number;
    earned_points: number;
    expired_points: number;
    reverted_points: number;
    expiring_points: number;
    expiring_accounts: number;
    pending_points: null;
    pending_points_status: 'not_available';
}

export interface LoyaltyAnalyticsComparison {
    label: string;
    value: number | null;
    available: boolean;
}

export interface LoyaltyAnalyticsSeriesPoint {
    key: string;
    label: string;
    movements: number;
    active_customers: number;
    earned_points: number;
    expired_points: number;
}

export interface LoyaltyAnalyticsMovementType {
    value: string;
    label: string;
    description: string;
    movements: number;
    credited_points: number;
    debited_points: number;
    net_points: number;
}

export interface LoyaltyAnalyticsProgramShare {
    public_id: string;
    name: string;
    active: boolean;
    accounts: number;
    accounts_with_activity: number;
    available_points: number;
}

export interface LoyaltyAnalyticsMovementRecord {
    public_id: string;
    date: string;
    type: string;
    type_label: string;
    customer_public_id: string;
    customer_name: string;
    program_name: string;
    credited_points: number;
    debited_points: number;
    net_points: number;
}

export interface LoyaltyAnalyticsProps extends SharedProps {
    available: boolean;
    filters: LoyaltyAnalyticsFilters;
    kpis: LoyaltyAnalyticsKpis;
    point_comparison: LoyaltyAnalyticsComparison[];
    series: {
        granularity: LoyaltyAnalyticsGranularity;
        points: LoyaltyAnalyticsSeriesPoint[];
    };
    movement_types: LoyaltyAnalyticsMovementType[];
    programs: LoyaltyAnalyticsProgramShare[];
    movements: Paginated<LoyaltyAnalyticsMovementRecord>;
    options: {
        programs: LoyaltyOperationsOption[];
        movements: LoyaltyOperationsOption[];
        statuses: LoyaltyOperationsOption[];
        per_page: number[];
        export_reports: LoyaltyAnalyticsExportOption[];
        export_formats: { value: LoyaltyAnalyticsExportFormat; label: string }[];
    };
    notice: string;
}

export type ExecutiveGranularity = 'day' | 'week' | 'month';

export type ExecutiveReport =
    | 'summary'
    | 'daily'
    | 'services'
    | 'barbers'
    | 'branches'
    | 'customers'
    | 'appointments'
    | 'all';

export type ExecutiveExportFormat = 'csv' | 'xlsx';

export interface ExecutiveFilters {
    date_from: string;
    date_to: string;
    branch: string;
    barber: string;
    service: string;
    status: string;
    per_page: number;
    report: ExecutiveReport;
}

export interface ExecutiveKpis {
    appointments: number;
    completed: number;
    cancelled: number;
    no_shows: number;
    services_reserved: number;
    new_customers: number;
    recurring_customers: number;
    customers_with_completed: number;
}

export interface ExecutiveComparisonRow {
    label: string;
    current: number;
    previous: number;
    delta: number;
}

export interface ExecutiveSeriesPoint {
    key: string;
    label: string;
    appointments: number;
    completed: number;
    cancelled: number;
    no_shows: number;
}

export interface ExecutiveUnavailableMetric {
    label: string;
    reason: string;
}

export interface ExecutiveDistributionRow {
    label: string;
    value: number;
    detail?: string;
    tone?: 'primary' | 'success' | 'warning' | 'danger' | 'neutral';
    public_id?: string | null;
}

export interface ExecutiveOption {
    value: string;
    label: string;
}

export interface ExecutiveReportOption {
    value: ExecutiveReport;
    label: string;
    description: string;
    formats?: ExecutiveExportFormat[];
}

export interface ExecutiveTable {
    headers: string[];
    rows: Array<Array<string | number>>;
    pagination: {
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
        from: number | null;
        to: number | null;
    } | null;
}

export interface ExecutiveDashboardProps extends SharedProps {
    available: boolean;
    filters: ExecutiveFilters;
    period: {
        current: { from: string; to: string };
        previous: { from: string; to: string };
        timezone: string;
        granularity: ExecutiveGranularity;
    };
    access: {
        scope: string;
        branch_restrictions: string;
        restrictions_note: string;
    };
    kpis: ExecutiveKpis;
    comparison: ExecutiveComparisonRow[];
    series: {
        granularity: ExecutiveGranularity;
        points: ExecutiveSeriesPoint[];
    };
    distributions: {
        statuses: ExecutiveDistributionRow[];
        barbers: ExecutiveDistributionRow[];
        branches: ExecutiveDistributionRow[];
        services: ExecutiveDistributionRow[];
    };
    unavailable_metrics: ExecutiveUnavailableMetric[];
    options: {
        branches: ExecutiveOption[];
        barbers: ExecutiveOption[];
        services: ExecutiveOption[];
        statuses: ExecutiveOption[];
        per_page: number[];
        reports: ExecutiveReportOption[];
    };
    notice: string;
}

export interface ExecutiveReportsProps extends SharedProps {
    available: boolean;
    filters: ExecutiveFilters;
    report: ExecutiveReport;
    definition: {
        label: string;
        description: string;
    };
    table: ExecutiveTable;
    options: {
        branches: ExecutiveOption[];
        barbers: ExecutiveOption[];
        services: ExecutiveOption[];
        statuses: ExecutiveOption[];
        per_page: number[];
        reports: ExecutiveReportOption[];
    };
    notice: string;
}

export interface CustomerShopProps extends Omit<SharedProps, 'tenant'> {
    tenant: {
        name: string;
        slug: string;
    };
    profile: {
        full_name: string;
        email: string | null;
        created_at: string | null;
    };
    card: {
        token_hint: string;
        issued_at: string | null;
    } | null;
    loyaltyNotice: string;
    loyalty: CustomerLoyaltyPayload;
}

export interface ServicesIndexProps extends SharedProps {
    services: Paginated<ServiceRecord>;
    filters: ServiceFilters;
    summary: ServiceCatalogSummary;
}

export interface ServiceShowProps extends SharedProps {
    service: ServiceRecord;
    barbers: Array<{ public_id: string; full_name: string; is_active: boolean }>;
    can_view_barbers: boolean;
}

export interface ServiceEditProps extends SharedProps {
    service: ServiceRecord;
}

export interface BarberRecord {
    public_id: string;
    first_name: string;
    last_name: string;
    full_name: string;
    email: string | null;
    phone: string | null;
    avatar_path: string | null;
    is_active: boolean;
    user_id: number | null;
    user: { id: number; name: string; email: string } | null;
    created_at: string | null;
    updated_at: string | null;
}

export interface BarberCatalogSummary {
    total: number;
    active: number;
    inactive: number;
}

export interface BarberServiceOption {
    public_id: string;
    name: string;
    is_active: boolean;
    price_display: string;
}

export interface MemberOption {
    id: number;
    name: string;
    email: string;
}

export interface BarbersIndexProps extends SharedProps {
    barbers: Paginated<BarberRecord>;
    filters: { q: string; status: string; per_page: number };
    summary: BarberCatalogSummary;
    available: boolean;
}

export interface BarberCreateProps extends SharedProps {
    members: MemberOption[];
}

export interface BarberEditProps extends SharedProps {
    barber: BarberRecord;
    members: MemberOption[];
}

export interface BarberShowProps extends SharedProps {
    barber: BarberRecord;
    services: Array<{ public_id: string; name: string; is_active: boolean }>;
}

export interface BarberServicesProps extends SharedProps {
    barber: {
        public_id: string;
        full_name: string;
        is_active: boolean;
    };
    services: BarberServiceOption[];
    assigned_service_ids: string[];
}

export interface AuditUserOption {
    id: number;
    name: string;
    email: string;
}

export interface AuditLogRecord {
    id: number;
    action: string;
    module: string;
    result: string;
    summary: string;
    created_at: string | null;
    user: AuditUserOption | null;
    auditable_type: string | null;
    auditable_id: number | null;
}

export interface AuditIndexProps extends SharedProps {
    logs: Paginated<AuditLogRecord>;
    filters: {
        module: string | null;
        action: string | null;
        result: string | null;
        user_id: number | null;
        date_from: string | null;
        date_to: string | null;
    };
    options: {
        modules: string[];
        actions: string[];
        results: string[];
        users: AuditUserOption[];
    };
    available: boolean;
}

export interface TenantSettingsInfo extends TenantInfo {
    timezone: string | null;
}

export interface TenantSettingsProps extends SharedProps {
    settings: TenantSettingsInfo;
    slugs: SlugRecord[];
}

export interface BookingSettingRecord {
    public_id: string;
    branch_id: number | null;
    slot_interval_minutes: number;
    min_booking_notice_minutes: number;
    max_booking_horizon_days: number;
    cancellation_window_minutes: number;
    no_show_tolerance_minutes: number;
    allow_public_booking: boolean;
    default_assignment_mode: string;
    allow_midnight_crossing: boolean;
    is_active: boolean;
}
export interface BookingSettingsEditProps extends SharedProps {
    globalSetting: BookingSettingRecord | null;
    branches: {
        public_id: string;
        name: string;
        is_active: boolean;
        setting: BookingSettingRecord | null;
    }[];
    defaults: BookingSettingRecord;
}
export interface BarberScheduleRecord {
    public_id: string;
    branch: { public_id: string | null; name: string | null };
    day_of_week: number;
    start_time_local: string;
    end_time_local: string;
    crosses_midnight: boolean;
    is_active: boolean;
    effective_from: string | null;
    effective_until: string | null;
}
export interface BarberSchedulesIndexProps extends SharedProps {
    barber: { public_id: string; full_name: string; is_active: boolean };
    branches: { id: number; public_id: string; name: string }[];
    schedules: BarberScheduleRecord[];
}
export interface BarberTimeOffRecord {
    public_id: string;
    branch: { public_id: string; name: string } | null;
    type: string;
    start_at_utc: string;
    end_at_utc: string;
    start_local: string;
    end_local: string;
    local_timezone: string;
    reason: string | null;
}
export interface BarberTimeOffsIndexProps extends SharedProps {
    barber: { public_id: string; full_name: string; is_active: boolean };
    branches: { id: number; public_id: string; name: string }[];
    timezone: string;
    timeOffs: BarberTimeOffRecord[];
}
export interface AvailabilityIndexProps extends SharedProps {
    branches: { public_id: string; name: string }[];
    barbers: { public_id: string; name: string }[];
    services: {
        id: number;
        public_id: string;
        name: string;
        duration_minutes: number;
        buffer_before_minutes: number;
        buffer_after_minutes: number;
    }[];
    timezone: string;
}
export type CommissionTargetType = 'barber' | 'service';
export type CommissionCalculationType = 'fixed' | 'percentage';
export interface CommissionRuleRecord {
    public_id: string;
    target_type: CommissionTargetType;
    target_label: string;
    calculation_type: CommissionCalculationType;
    rate_bps: number | null;
    value: string | null;
    value_display: string;
    barber: { public_id: string; full_name: string; is_active: boolean } | null;
    service: { public_id: string; name: string; is_active: boolean } | null;
    is_active: boolean;
    created_at: string | null;
    updated_at: string | null;
}
export interface CommissionTargetOption {
    public_id: string;
    label: string;
    is_active: boolean;
}
export interface CommissionRuleOptionGroup {
    barbers: CommissionTargetOption[];
    services: CommissionTargetOption[];
}
export interface CommissionHistoryRecord {
    action: string;
    action_label: string;
    result: string;
    user: string | null;
    created_at: string | null;
}
export interface CommissionsIndexProps extends SharedProps {
    rules: Paginated<CommissionRuleRecord>;
    filters: { q: string; status: string; type: string; per_page: number };
    summary: { total: number; active: number; inactive: number };
    available: boolean;
}
export interface CommissionCreateProps extends SharedProps {
    options: CommissionRuleOptionGroup;
}
export interface CommissionEditProps extends SharedProps {
    rule: CommissionRuleRecord;
    options: CommissionRuleOptionGroup;
}
export interface CommissionShowProps extends SharedProps {
    rule: CommissionRuleRecord;
    history: CommissionHistoryRecord[];
    can_update: boolean;
}

export type OperationalActivityActionKind = 'link' | 'unavailable';

export interface OperationalActivityAction {
    key: string;
    label: string;
    kind: OperationalActivityActionKind;
    href: string | null;
    method: 'GET' | null;
    enabled: boolean;
    reason: string | null;
}

export interface OperationalActivityItem {
    public_id: string;
    section: string;
    section_label: string;
    status: string;
    status_label: string;
    priority: 'high' | 'medium' | 'low';
    priority_label: string;
    reason: string;
    date: string;
    time: string;
    end_time: string;
    timezone: string;
    timezone_origin: 'branch' | 'tenant';
    event: { label: string | null; date: string | null; time: string | null };
    branch: { public_id: string; name: string; timezone: string } | null;
    barber: { public_id: string; name: string } | null;
    customer: {
        public_id: string;
        display_name: string;
        is_active: boolean;
        is_merged: boolean;
    } | null;
    services: { name: string; duration_minutes: number }[];
    pending_services: string[];
    cancellation_reason: string | null;
    actions: OperationalActivityAction[];
}

export interface OperationalActivitySummary {
    key: string;
    label: string;
    count: number;
    tone: 'primary' | 'success' | 'warning' | 'danger' | 'neutral';
}

export interface OperationalActivityFilters {
    date: string;
    branch: string;
    barber: string;
    section: string;
    per_page: number;
    page: number;
    appointment: string;
}

export interface OperationalActivityOption {
    value: string;
    label: string;
}

export interface OperationalBranchOption extends OperationalActivityOption {
    timezone: string;
}

export interface OperationalActivityOptions {
    branches: OperationalBranchOption[];
    barbers: OperationalActivityOption[];
    sections: OperationalActivityOption[];
    per_page: number[];
}

export interface OperationalActivityUnavailable {
    key: string;
    label: string;
    reason: string;
}

export interface OperationalActivityLiveAlert {
    key: string;
    tone: 'danger' | 'warning' | 'info' | 'success';
    label: string;
    description: string;
}

export interface OperationalActivityLive {
    refresh_interval_seconds: number;
    in_service: number;
    checked_in: number;
    starting_soon: number;
    overdue: number;
    alerts: OperationalActivityLiveAlert[];
}

export interface OperationalActivityWorkloadRow {
    key: string;
    name: string;
    appointment_count: number;
    active_count: number;
    attention_count: number;
    booked_minutes: number;
    href: string | null;
}

export interface OperationalActivityWorkload {
    by_barber: OperationalActivityWorkloadRow[];
    by_branch: OperationalActivityWorkloadRow[];
}

export interface OperationalActivityIncidentMoment {
    date: string;
    time: string;
    timezone: string;
}

export interface OperationalActivityIncidentOption {
    value: string;
    label: string;
}

export interface OperationalActivityIncidentAppointment {
    public_id: string;
    date: string;
    time: string;
    end_time: string;
    href: string;
    branch: { public_id: string; name: string } | null;
    barber: string | null;
    customer: string | null;
}

export interface OperationalActivityIncident {
    public_id: string;
    type: string;
    type_label: string;
    status: 'open' | 'resolved';
    status_label: string;
    description: string;
    resolution_note: string | null;
    reported_by: string | null;
    reported_at: OperationalActivityIncidentMoment;
    resolved_by: string | null;
    resolved_at: OperationalActivityIncidentMoment | null;
    can_resolve: boolean;
    appointment: OperationalActivityIncidentAppointment;
}

export interface OperationalActivityIncidents {
    can_create: boolean;
    can_resolve: boolean;
    types: OperationalActivityIncidentOption[];
    open: OperationalActivityIncident[];
    history: OperationalActivityIncident[];
    history_limit: number;
    limited: boolean;
    notice: string;
}

export interface OperationalActivityTimelineEntry {
    key: string;
    label: string;
    from_status: string | null;
    from_status_label: string | null;
    to_status: string;
    to_status_label: string;
    date: string;
    time: string;
    timezone: string;
    reason: string | null;
    actor_type: string | null;
    appointment: { public_id: string; href: string };
    branch: { public_id: string; name: string } | null;
    barber: string | null;
    customer: string | null;
}

export interface OperationalActivityProps {
    available: boolean;
    generated_at: { date: string; time: string };
    date: string;
    timezone: string;
    scope: 'tenant' | 'own_barber';
    filters: OperationalActivityFilters;
    options: OperationalActivityOptions;
    live: OperationalActivityLive;
    summary: OperationalActivitySummary[];
    workload: OperationalActivityWorkload;
    incidents: OperationalActivityIncidents;
    timeline: OperationalActivityTimelineEntry[];
    items: Paginated<OperationalActivityItem>;
    unavailable: OperationalActivityUnavailable[];
    notice: string;
}

export interface OperationalActivityPageProps extends SharedProps {
    activity: OperationalActivityProps;
}

export type AppointmentCareActionKind = 'link' | 'unavailable';

export interface AppointmentCareAction {
    key: string;
    label: string;
    kind: AppointmentCareActionKind;
    href: string | null;
    method: 'GET' | null;
    enabled: boolean;
    reason: string | null;
}

export interface AppointmentCareTimelineEntry {
    key: string;
    label: string;
    date: string;
    time: string;
}

export interface AppointmentCareItem {
    public_id: string;
    section: string;
    section_label: string;
    status: string;
    status_label: string;
    priority: 'high' | 'medium' | 'low';
    priority_label: string;
    reason: string;
    date: string;
    time: string;
    end_time: string;
    timezone: string;
    timezone_origin: 'branch' | 'tenant';
    branch: { public_id: string; name: string; timezone: string } | null;
    barber: { public_id: string; name: string } | null;
    customer: {
        public_id: string;
        display_name: string;
        email: string | null;
        phone: string | null;
        is_active: boolean;
        is_merged: boolean;
    } | null;
    services: { name: string; duration_minutes: number }[];
    pending_services: string[];
    notes: string | null;
    cancellation_reason: string | null;
    estimated_price: { minor: number; currency: string; notice: string };
    timeline: AppointmentCareTimelineEntry[];
    actions: AppointmentCareAction[];
}

export interface AppointmentCareSummary {
    key: string;
    label: string;
    count: number;
    tone: 'primary' | 'success' | 'warning' | 'danger' | 'neutral';
}

export interface AppointmentCareFilters {
    date: string;
    branch: string;
    barber: string;
    status: string;
    time_window: string;
    per_page: number;
    page: number;
    appointment: string;
}

export interface AppointmentCareOption {
    value: string;
    label: string;
}

export interface AppointmentCareBranchOption extends AppointmentCareOption {
    timezone: string;
}

export interface AppointmentCareOptions {
    branches: AppointmentCareBranchOption[];
    barbers: AppointmentCareOption[];
    statuses: AppointmentCareOption[];
    time_windows: AppointmentCareOption[];
    per_page: number[];
}

export interface AppointmentCareUnavailable {
    key: string;
    label: string;
    reason: string;
}

export interface AppointmentCareProps {
    available: boolean;
    generated_at: { date: string; time: string };
    date: string;
    timezone: string;
    scope: 'tenant' | 'own_barber';
    filters: AppointmentCareFilters;
    options: AppointmentCareOptions;
    summary: AppointmentCareSummary[];
    items: Paginated<AppointmentCareItem>;
    unavailable: AppointmentCareUnavailable[];
    notice: string;
}

export interface AppointmentCarePageProps extends SharedProps {
    care: AppointmentCareProps;
}

export interface AppointmentControlContextLink {
    key: string;
    label: string;
    description: string;
    href: string;
}

export interface AppointmentControlCenterProps {
    available: boolean;
    generated_at: { date: string; time: string };
    date: string;
    timezone: string;
    scope: 'tenant' | 'own_barber';
    filters: AppointmentCareFilters;
    options: AppointmentCareOptions;
    summary: AppointmentCareSummary[];
    items: Paginated<AppointmentCareItem>;
    activity_summary: OperationalActivitySummary[];
    live: OperationalActivityLive;
    workload: OperationalActivityWorkload;
    incidents: OperationalActivityIncidents;
    timeline: OperationalActivityTimelineEntry[];
    unavailable: AppointmentCareUnavailable[];
    notice: string;
    context_links: AppointmentControlContextLink[];
}

export interface AppointmentControlCenterPageProps extends SharedProps {
    control: AppointmentControlCenterProps;
}
