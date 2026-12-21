@extends('layouts.app')

@section('title', ($branding['brand_title'] ?? 'Din Taifung Membership') . ' — DreamPos Membership')

@section('content')
<div class="min-vh-100 d-flex flex-column flex-lg-row bg-slate-100">
    {{-- Desktop Sidebar --}}
    <aside class="d-none d-lg-flex flex-column flex-shrink-0 text-white shadow-lg" style="width: 268px; min-height: 100vh; background: linear-gradient(180deg, #1e3a8a 0%, #312e81 48%, #0f172a 100%);">
        <div class="p-4 border-bottom border-white border-opacity-10">
            <div class="d-flex align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2 overflow-hidden">
                    <div id="sidebar-logo-box" class="rounded-3 bg-primary d-flex align-items-center justify-content-center flex-shrink-0 overflow-hidden" style="width: 38px; height: 38px;">
                        @if(!empty($branding['logo_url']))
                            <img src="{{ $branding['logo_url'] }}" alt="Logo" class="w-100 h-100 object-fit-cover bg-white">
                        @else
                            <i class="fa-solid fa-store text-white"></i>
                        @endif
                    </div>
                    <div class="overflow-hidden">
                        <div class="fw-bold text-truncate" id="sidebar-brand-title">{{ $branding['brand_title'] }}</div>
                        <div class="text-xs text-indigo-200">Membership</div>
                    </div>
                </div>
                {{-- Executive Member History Modal (Top 5 Favorite Items + Last 50 Transactions) --}}
<div class="modal fade" id="execHistoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-slate-900 text-white">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-clock-rotate-left me-2"></i>Member Insights: <span id="eh-title"></span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-3" id="eh-summary-cards"></div>
                <div class="row g-3">
                    <div class="col-12 col-md-5">
                        <h6 class="fw-bold small text-uppercase text-muted"><i class="fa-solid fa-star text-warning me-1"></i>Top 5 Favorite Menu Items</h6>
                        <ul class="list-group list-group-flush border rounded-3" id="eh-fav-list"></ul>
                    </div>
                    <div class="col-12 col-md-7">
                        <h6 class="fw-bold small text-uppercase text-muted"><i class="fa-solid fa-receipt text-primary me-1"></i>Last 50 Transactions</h6>
                        <div class="table-responsive border rounded-3" style="max-height: 300px;">
                            <table class="table table-sm table-hover small mb-0">
                                <thead class="table-light"><tr><th>Receipt</th><th>Date</th><th>Outlet</th><th>Pay</th><th class="text-end">Total</th></tr></thead>
                                <tbody id="eh-tx-tbody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Send Promo Email Modal --}}
<div class="modal fade" id="promoEmailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-envelope text-primary me-2"></i>Send Promo Email</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="promo-email-form" enctype="multipart/form-data">
                <div class="modal-body row g-3">
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Recipient Email(s) *</label>
                        <input type="text" name="to_email" id="pe-to" class="form-control" placeholder="customer@example.com" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Subject *</label>
                        <input type="text" name="subject" id="pe-subject" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Message *</label>
                        <textarea name="body" id="pe-body" class="form-control" rows="4" required></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Attachment (Optional, max 5MB)</label>
                        <input type="file" name="attachment" id="pe-file" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-paper-plane me-1"></i> Send Email</button>
                </div>
            </form>
        </div>
    </div>
</div>

@if($user->isManagementAll())
                    <button type="button" class="btn btn-sm btn-outline-secondary border-0 text-slate-400" data-bs-toggle="modal" data-bs-target="#brandingModal" title="Customize Logo &amp; Title">
                        <i class="fa-solid fa-image"></i>
                    </button>
                @endif
            </div>
        </div>

        <nav class="flex-grow-1 p-3 d-flex flex-column gap-1" id="desktop-nav">
            @if(!$user->isMemberRole())
                <div class="text-uppercase text-indigo-200 fw-semibold px-2 pt-2 pb-1" style="font-size: 11px; letter-spacing: .06em;">Membership</div>
                <button type="button" class="nav-tab-btn btn text-start text-white d-flex align-items-center gap-2 px-3 py-2 rounded-3 active bg-primary shadow-sm" data-tab="exec-dashboard">
                    <i class="fa-solid fa-gauge-high fa-fw text-sky-300"></i> <span>Executive Dashboard</span>
                </button>
                <button type="button" class="nav-tab-btn btn text-start text-slate-200 d-flex align-items-center gap-2 px-3 py-2 rounded-3" data-tab="levels">
                    <i class="fa-solid fa-sliders fa-fw text-amber-300"></i> <span>Member Level &amp; Points</span>
                </button>
                <button type="button" class="nav-tab-btn btn text-start text-slate-200 d-flex align-items-center gap-2 px-3 py-2 rounded-3" data-tab="tiers">
                    <i class="fa-solid fa-layer-group fa-fw text-violet-300"></i> <span>Member Tier</span>
                </button>
                <button type="button" class="nav-tab-btn btn text-start text-slate-200 d-flex align-items-center gap-2 px-3 py-2 rounded-3" data-tab="members">
                    <i class="fa-solid fa-users fa-fw text-cyan-300"></i> <span>Members</span>
                </button>
                <button type="button" class="nav-tab-btn btn text-start text-slate-200 d-flex align-items-center gap-2 px-3 py-2 rounded-3" data-tab="outlets">
                    <i class="fa-solid fa-shop fa-fw text-emerald-300"></i> <span>Outlets &amp; Brands</span>
                </button>
                <button type="button" class="nav-tab-btn btn text-start text-slate-200 d-flex align-items-center gap-2 px-3 py-2 rounded-3" data-tab="rewards">
                    <i class="fa-solid fa-gift fa-fw text-rose-300"></i> <span>Rewards</span>
                </button>
                @if($user->canViewReports())
                    <div class="text-uppercase text-slate-400 fw-semibold px-2 pt-3 pb-1" style="font-size: 11px; letter-spacing: .06em;">Reports</div>
                    <button type="button" id="toggleReportsMenuBtn" class="btn text-start text-slate-300 d-flex align-items-center justify-content-between px-3 py-2 rounded-3">
                        <span><i class="fa-solid fa-chart-line fa-fw me-2"></i>Member Reports</span>
                        <i class="fa-solid fa-chevron-down small" id="reportsChevron"></i>
                    </button>
                    <div class="ps-2" id="desktopReportsMenu">
                        <div class="d-flex flex-column gap-1 border-start border-secondary border-opacity-50 ps-2">
                            <button type="button" class="nav-tab-btn btn btn-sm text-start text-slate-300 px-2 py-1 rounded-2" data-tab="reports" data-report="member_sales_summary">Member Sales Summary</button>
                            <button type="button" class="nav-tab-btn btn btn-sm text-start text-slate-300 px-2 py-1 rounded-2" data-tab="reports" data-report="member_sales_detail">Member Sales Detail</button>
                            <button type="button" class="nav-tab-btn btn btn-sm text-start text-slate-300 px-2 py-1 rounded-2" data-tab="reports" data-report="top_member_spending">Top Member Spending</button>
                            <button type="button" class="nav-tab-btn btn btn-sm text-start text-slate-300 px-2 py-1 rounded-2" data-tab="reports" data-report="top_member_visit">Top Member Visit</button>
                            <button type="button" class="nav-tab-btn btn btn-sm text-start text-slate-300 px-2 py-1 rounded-2" data-tab="reports" data-report="member_trans_point">Member Trans Point</button>
                            <button type="button" class="nav-tab-btn btn btn-sm text-start text-slate-300 px-2 py-1 rounded-2" data-tab="reports" data-report="member_tambahan_point">Member Bonus Point</button>
                            <button type="button" class="nav-tab-btn btn btn-sm text-start text-slate-300 px-2 py-1 rounded-2" data-tab="reports" data-report="member_pos_transaksi">Member POS Transactions</button>
                            <button type="button" class="nav-tab-btn btn btn-sm text-start text-slate-300 px-2 py-1 rounded-2" data-tab="reports" data-report="member_reward_point">Member Reward Point</button>
                            <button type="button" class="nav-tab-btn btn btn-sm text-start text-slate-300 px-2 py-1 rounded-2" data-tab="reports" data-report="member_point_edit">Point Adjustment History</button>
                        </div>
                    </div>
                @endif
                {{-- Member Tier Modal --}}
<div class="modal fade" id="tierModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="tierModalTitle">Add Member Tier</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="tier-form">
                <div class="modal-body row g-3">
                    <input type="hidden" id="tm-id">
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Tier Name *</label>
                        <input type="text" id="tm-name" class="form-control" maxlength="30" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tier Level *</label>
                        <input type="number" id="tm-level" class="form-control" value="1" min="1" max="99" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Earn Multiplier (x) *</label>
                        <input type="number" step="0.01" id="tm-mult" class="form-control" value="1.00" min="0.1" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Point Value (Rp) *</label>
                        <input type="number" step="0.01" id="tm-pval" class="form-control" value="10000" min="0" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Redeem Value (Rp)</label>
                        <input type="number" step="0.01" id="tm-rval" class="form-control" value="1" min="0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Min Transaction (Rp)</label>
                        <input type="number" step="0.01" id="tm-mintrans" class="form-control" value="0" min="0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Upgrade Min Spend (Rp)</label>
                        <input type="number" step="0.01" id="tm-upspend" class="form-control" placeholder="Optional">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Upgrade Min Point</label>
                        <input type="number" step="0.01" id="tm-uppoint" class="form-control" placeholder="Optional">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Fee (Rp)</label>
                        <input type="number" step="0.01" id="tm-fee" class="form-control" value="0" min="0">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Valid (Mo)</label>
                        <input type="number" id="tm-valid" class="form-control" placeholder="Lifetime">
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="tm-active" checked>
                            <label class="form-check-label small fw-semibold" for="tm-active">Tier is Active</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                    @if($user->isManagementAll() || $user->isManagementLimited())
                        <button type="submit" class="btn btn-primary">Save Tier</button>
                    @endif
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Executive Member History Modal (Top 5 Favorite Items + Last 50 Transactions) --}}
<div class="modal fade" id="execHistoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-slate-900 text-white">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-clock-rotate-left me-2"></i>Member Insights: <span id="eh-title"></span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-3" id="eh-summary-cards"></div>
                <div class="row g-3">
                    <div class="col-12 col-md-5">
                        <h6 class="fw-bold small text-uppercase text-muted"><i class="fa-solid fa-star text-warning me-1"></i>Top 5 Favorite Menu Items</h6>
                        <ul class="list-group list-group-flush border rounded-3" id="eh-fav-list"></ul>
                    </div>
                    <div class="col-12 col-md-7">
                        <h6 class="fw-bold small text-uppercase text-muted"><i class="fa-solid fa-receipt text-primary me-1"></i>Last 50 Transactions</h6>
                        <div class="table-responsive border rounded-3" style="max-height: 300px;">
                            <table class="table table-sm table-hover small mb-0">
                                <thead class="table-light"><tr><th>Receipt</th><th>Date</th><th>Outlet</th><th>Pay</th><th class="text-end">Total</th></tr></thead>
                                <tbody id="eh-tx-tbody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Send Promo Email Modal --}}
<div class="modal fade" id="promoEmailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-envelope text-primary me-2"></i>Send Promo Email</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="promo-email-form" enctype="multipart/form-data">
                <div class="modal-body row g-3">
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Recipient Email(s) *</label>
                        <input type="text" name="to_email" id="pe-to" class="form-control" placeholder="customer@example.com" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Subject *</label>
                        <input type="text" name="subject" id="pe-subject" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Message *</label>
                        <textarea name="body" id="pe-body" class="form-control" rows="4" required></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Attachment (Optional, max 5MB)</label>
                        <input type="file" name="attachment" id="pe-file" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-paper-plane me-1"></i> Send Email</button>
                </div>
            </form>
        </div>
    </div>
</div>

@if($user->isManagementAll())
                    <div class="text-uppercase text-slate-400 fw-semibold px-2 pt-3 pb-1" style="font-size: 11px; letter-spacing: .06em;">Administration</div>
                    <button type="button" class="nav-tab-btn btn text-start text-slate-300 d-flex align-items-center gap-2 px-3 py-2 rounded-3" data-tab="users">
                        <i class="fa-solid fa-user-shield fa-fw"></i> <span>Branch Users</span>
                    </button>
                @endif
            @else
                <div class="text-uppercase text-slate-400 fw-semibold px-2 pt-2 pb-1" style="font-size: 11px; letter-spacing: .06em;">My Membership</div>
                <button type="button" class="nav-tab-btn btn text-start text-white d-flex align-items-center gap-2 px-3 py-2 rounded-3 active bg-primary" data-tab="member-home">
                    <i class="fa-solid fa-id-card fa-fw"></i> <span>Profile &amp; History</span>
                </button>
                <button type="button" class="nav-tab-btn btn text-start text-slate-300 d-flex align-items-center gap-2 px-3 py-2 rounded-3" data-tab="rewards">
                    <i class="fa-solid fa-gift fa-fw"></i> <span>Available Rewards</span>
                </button>
            @endif
        </nav>

        <div class="p-3 border-top border-white border-opacity-10">
            <div class="rounded-3 p-3 mb-2" style="background: rgba(255,255,255,0.08);">
                <div class="fw-semibold text-sm text-truncate">{{ $user->full_name ?: $user->Usr }}</div>
                <div class="text-xs text-indigo-200 text-truncate">{{ $user->Email }}</div>
                <span class="badge bg-info text-dark mt-2">{{ $user->roleLabel() }}</span>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-outline-light btn-sm w-100">
                    <i class="fa-solid fa-right-from-bracket me-1"></i> Sign Out
                </button>
            </form>
        </div>
    </aside>

    {{-- Mobile Offcanvas Sidebar --}}
    <div class="offcanvas offcanvas-start text-white" tabindex="-1" id="mobileSidebar" style="width: 270px; background: linear-gradient(180deg, #1e3a8a 0%, #312e81 48%, #0f172a 100%);">
        <div class="offcanvas-header border-bottom border-white border-opacity-10">
            <h5 class="offcanvas-title fw-bold d-flex align-items-center gap-2">
                @if(!empty($branding['logo_url']))
                    <img src="{{ $branding['logo_url'] }}" alt="Logo" class="rounded-2 bg-white object-fit-cover" style="width:28px;height:28px;">
                @else
                    <i class="fa-solid fa-store text-primary"></i>
                @endif
                <span>{{ $branding['brand_title'] }}</span>
            </h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column justify-content-between p-3">
            <nav class="d-flex flex-column gap-1" id="mobile-nav">
                @if(!$user->isMemberRole())
                    <button type="button" class="nav-tab-btn btn text-start text-white d-flex align-items-center gap-2 px-3 py-2 rounded-3 active bg-primary" data-tab="exec-dashboard" data-bs-dismiss="offcanvas">
                        <i class="fa-solid fa-gauge-high fa-fw text-sky-300"></i> <span>Executive Dashboard</span>
                    </button>
                    <button type="button" class="nav-tab-btn btn text-start text-slate-200 d-flex align-items-center gap-2 px-3 py-2 rounded-3" data-tab="levels" data-bs-dismiss="offcanvas">
                        <i class="fa-solid fa-sliders fa-fw text-amber-300"></i> <span>Member Level &amp; Points</span>
                    </button>
                    <button type="button" class="nav-tab-btn btn text-start text-slate-200 d-flex align-items-center gap-2 px-3 py-2 rounded-3" data-tab="tiers" data-bs-dismiss="offcanvas">
                        <i class="fa-solid fa-layer-group fa-fw text-violet-300"></i> <span>Member Tier</span>
                    </button>
                    <button type="button" class="nav-tab-btn btn text-start text-slate-200 d-flex align-items-center gap-2 px-3 py-2 rounded-3" data-tab="members" data-bs-dismiss="offcanvas">
                        <i class="fa-solid fa-users fa-fw text-cyan-300"></i> <span>Members</span>
                    </button>
                    <button type="button" class="nav-tab-btn btn text-start text-slate-300 d-flex align-items-center gap-2 px-3 py-2 rounded-3" data-tab="outlets" data-bs-dismiss="offcanvas">
                        <i class="fa-solid fa-shop fa-fw"></i> <span>Outlets &amp; Brands</span>
                    </button>
                    <button type="button" class="nav-tab-btn btn text-start text-slate-300 d-flex align-items-center gap-2 px-3 py-2 rounded-3" data-tab="rewards" data-bs-dismiss="offcanvas">
                        <i class="fa-solid fa-gift fa-fw"></i> <span>Rewards</span>
                    </button>
                    @if($user->canViewReports())
                        <div class="text-uppercase text-slate-400 fw-semibold px-2 pt-2 pb-1" style="font-size: 11px; letter-spacing: .06em;">Member Reports</div>
                        <button type="button" class="nav-tab-btn btn btn-sm text-start text-slate-300 px-3 py-1 rounded-2" data-tab="reports" data-report="member_sales_summary" data-bs-dismiss="offcanvas">Member Sales Summary</button>
                        <button type="button" class="nav-tab-btn btn btn-sm text-start text-slate-300 px-3 py-1 rounded-2" data-tab="reports" data-report="member_sales_detail" data-bs-dismiss="offcanvas">Member Sales Detail</button>
                        <button type="button" class="nav-tab-btn btn btn-sm text-start text-slate-300 px-3 py-1 rounded-2" data-tab="reports" data-report="top_member_spending" data-bs-dismiss="offcanvas">Top Member Spending</button>
                        <button type="button" class="nav-tab-btn btn btn-sm text-start text-slate-300 px-3 py-1 rounded-2" data-tab="reports" data-report="top_member_visit" data-bs-dismiss="offcanvas">Top Member Visit</button>
                        <button type="button" class="nav-tab-btn btn btn-sm text-start text-slate-300 px-3 py-1 rounded-2" data-tab="reports" data-report="member_trans_point" data-bs-dismiss="offcanvas">Member Trans Point</button>
                        <button type="button" class="nav-tab-btn btn btn-sm text-start text-slate-300 px-3 py-1 rounded-2" data-tab="reports" data-report="member_tambahan_point" data-bs-dismiss="offcanvas">Member Bonus Point</button>
                        <button type="button" class="nav-tab-btn btn btn-sm text-start text-slate-300 px-3 py-1 rounded-2" data-tab="reports" data-report="member_pos_transaksi" data-bs-dismiss="offcanvas">Member POS Transactions</button>
                        <button type="button" class="nav-tab-btn btn btn-sm text-start text-slate-300 px-3 py-1 rounded-2" data-tab="reports" data-report="member_reward_point" data-bs-dismiss="offcanvas">Member Reward Point</button>
                        <button type="button" class="nav-tab-btn btn btn-sm text-start text-slate-300 px-3 py-1 rounded-2" data-tab="reports" data-report="member_point_edit" data-bs-dismiss="offcanvas">Point Adjustment History</button>
                    @endif
                    {{-- Member Tier Modal --}}
<div class="modal fade" id="tierModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="tierModalTitle">Add Member Tier</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="tier-form">
                <div class="modal-body row g-3">
                    <input type="hidden" id="tm-id">
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Tier Name *</label>
                        <input type="text" id="tm-name" class="form-control" maxlength="30" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tier Level *</label>
                        <input type="number" id="tm-level" class="form-control" value="1" min="1" max="99" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Earn Multiplier (x) *</label>
                        <input type="number" step="0.01" id="tm-mult" class="form-control" value="1.00" min="0.1" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Point Value (Rp) *</label>
                        <input type="number" step="0.01" id="tm-pval" class="form-control" value="10000" min="0" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Redeem Value (Rp)</label>
                        <input type="number" step="0.01" id="tm-rval" class="form-control" value="1" min="0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Min Transaction (Rp)</label>
                        <input type="number" step="0.01" id="tm-mintrans" class="form-control" value="0" min="0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Upgrade Min Spend (Rp)</label>
                        <input type="number" step="0.01" id="tm-upspend" class="form-control" placeholder="Optional">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Upgrade Min Point</label>
                        <input type="number" step="0.01" id="tm-uppoint" class="form-control" placeholder="Optional">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Fee (Rp)</label>
                        <input type="number" step="0.01" id="tm-fee" class="form-control" value="0" min="0">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Valid (Mo)</label>
                        <input type="number" id="tm-valid" class="form-control" placeholder="Lifetime">
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="tm-active" checked>
                            <label class="form-check-label small fw-semibold" for="tm-active">Tier is Active</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                    @if($user->isManagementAll() || $user->isManagementLimited())
                        <button type="submit" class="btn btn-primary">Save Tier</button>
                    @endif
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Executive Member History Modal (Top 5 Favorite Items + Last 50 Transactions) --}}
<div class="modal fade" id="execHistoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-slate-900 text-white">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-clock-rotate-left me-2"></i>Member Insights: <span id="eh-title"></span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-3" id="eh-summary-cards"></div>
                <div class="row g-3">
                    <div class="col-12 col-md-5">
                        <h6 class="fw-bold small text-uppercase text-muted"><i class="fa-solid fa-star text-warning me-1"></i>Top 5 Favorite Menu Items</h6>
                        <ul class="list-group list-group-flush border rounded-3" id="eh-fav-list"></ul>
                    </div>
                    <div class="col-12 col-md-7">
                        <h6 class="fw-bold small text-uppercase text-muted"><i class="fa-solid fa-receipt text-primary me-1"></i>Last 50 Transactions</h6>
                        <div class="table-responsive border rounded-3" style="max-height: 300px;">
                            <table class="table table-sm table-hover small mb-0">
                                <thead class="table-light"><tr><th>Receipt</th><th>Date</th><th>Outlet</th><th>Pay</th><th class="text-end">Total</th></tr></thead>
                                <tbody id="eh-tx-tbody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Send Promo Email Modal --}}
<div class="modal fade" id="promoEmailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-envelope text-primary me-2"></i>Send Promo Email</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="promo-email-form" enctype="multipart/form-data">
                <div class="modal-body row g-3">
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Recipient Email(s) *</label>
                        <input type="text" name="to_email" id="pe-to" class="form-control" placeholder="customer@example.com" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Subject *</label>
                        <input type="text" name="subject" id="pe-subject" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Message *</label>
                        <textarea name="body" id="pe-body" class="form-control" rows="4" required></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Attachment (Optional, max 5MB)</label>
                        <input type="file" name="attachment" id="pe-file" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-paper-plane me-1"></i> Send Email</button>
                </div>
            </form>
        </div>
    </div>
</div>

@if($user->isManagementAll())
                        <button type="button" class="nav-tab-btn btn text-start text-slate-300 d-flex align-items-center gap-2 px-3 py-2 rounded-3" data-tab="users" data-bs-dismiss="offcanvas">
                            <i class="fa-solid fa-user-shield fa-fw"></i> <span>Branch Users</span>
                        </button>
                    @endif
                @else
                    <button type="button" class="nav-tab-btn btn text-start text-white d-flex align-items-center gap-2 px-3 py-2 rounded-3 active bg-primary" data-tab="member-home" data-bs-dismiss="offcanvas">
                        <i class="fa-solid fa-id-card fa-fw"></i> <span>Profile &amp; History</span>
                    </button>
                    <button type="button" class="nav-tab-btn btn text-start text-slate-300 d-flex align-items-center gap-2 px-3 py-2 rounded-3" data-tab="rewards" data-bs-dismiss="offcanvas">
                        <i class="fa-solid fa-gift fa-fw"></i> <span>Available Rewards</span>
                    </button>
                @endif
            </nav>
            <div class="pt-3 border-top border-secondary border-opacity-25">
                <div class="small fw-semibold">{{ $user->full_name ?: $user->Usr }}</div>
                <div class="text-xs text-slate-400 mb-2">{{ $user->roleLabel() }}</div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-light btn-sm w-100">
                        <i class="fa-solid fa-right-from-bracket me-1"></i> Sign Out
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- Main Workspace --}}
    <div class="flex-grow-1 d-flex flex-column min-w-0">
        {{-- Top Header --}}
        <header class="bg-white border-bottom px-3 px-lg-4 py-3 d-flex align-items-center justify-content-between sticky-top">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar" aria-label="Menu">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <div>
                    <h1 class="h5 fw-bold mb-0 text-slate-800" id="page-title">
                        {{ $user->isMemberRole() ? 'My Membership Profile' : 'Membership Executive Dashboard' }}
                    </h1>
                    <div class="text-xs text-muted">
                        <strong>{{ $branchInfo->Nama ?? 'Din Taifung' }}</strong> &bull;
                        Accessible Outlets: <strong>{{ $outlets->count() }}</strong>
                    </div>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle d-none d-sm-inline-flex align-items-center gap-1 px-2 py-1">
                    <i class="fa-solid fa-user-check"></i> {{ $user->Usr }} ({{ $user->roleLabel() }})
                </span>
            </div>
        </header>

        <main class="p-3 p-lg-4 flex-grow-1">
            {{-- Global Toast Alert --}}
            <div id="portal-alert" class="alert d-none shadow-sm mb-3" role="alert"></div>

            @if(!$user->isMemberRole())
                {{-- ==================== TAB 0: MEMBERSHIP EXECUTIVE DASHBOARD ==================== --}}
                <style>
                    .mb-header-banner { background: linear-gradient(135deg, #0f172a 0%, #1e293b 55%, #334155 100%); border-radius: 16px; padding: 20px 24px; color: #f8fafc; margin-bottom: 18px; box-shadow: 0 10px 25px rgba(15,23,42,0.14); }
                    .kpi-card { border: 1px solid #e2e8f0; border-radius: 14px; transition: transform .2s, box-shadow .2s; height: 100%; cursor: pointer; user-select: none; }
                    .kpi-card:hover { transform: translateY(-3px); box-shadow: 0 12px 24px rgba(15,23,42,0.12); }
                    .kpi-bday { background: linear-gradient(135deg, #fff1f2 0%, #ffe4e6 100%); border-left: 5px solid #f43f5e !important; }
                    .kpi-spend { background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%); border-left: 5px solid #10b981 !important; }
                    .kpi-qty { background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%); border-left: 5px solid #3b82f6 !important; }
                    .kpi-active { background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%); border-left: 5px solid #f59e0b !important; }
                    .kpi-icon { width: 46px; height: 46px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0; }
                    .kpi-icon-bday { background: rgba(244,63,94,.14); color: #e11d48; }
                    .kpi-icon-spend { background: rgba(16,185,129,.14); color: #059669; }
                    .kpi-icon-qty { background: rgba(59,130,246,.14); color: #2563eb; }
                    .kpi-icon-active { background: rgba(245,158,11,.14); color: #d97706; }
                    .dash-panel { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; box-shadow: 0 2px 10px rgba(15,23,42,.03); overflow: hidden; margin-bottom: 20px; }
                    .dash-panel.section-highlight { box-shadow: 0 0 0 3px rgba(59,130,246,.35), 0 10px 25px rgba(15,23,42,.08); }
                    .rank-pill { width: 26px; height: 26px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-weight: 700; font-size: .78rem; }
                    .rank-1 { background: #fef3c7; color: #b45309; }
                    .rank-2 { background: #e2e8f0; color: #334155; }
                    .rank-3 { background: #ffedd5; color: #c2410c; }
                    .rank-other { background: #f1f5f9; color: #64748b; }
                    .avatar-init { width: 34px; height: 34px; border-radius: 10px; background: #e0e7ff; color: #3730a3; font-weight: 700; font-size: .78rem; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
                </style>
                <section id="tab-exec-dashboard" class="tab-panel">
                    <div class="mb-header-banner d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <h2 class="h4 fw-bold mb-1">Membership Executive Dashboard</h2>
                            <p class="small text-slate-300 mb-0">Birthdays, top spending, visit frequency &amp; active member insights.</p>
                        </div>
                        <span class="badge bg-white text-dark px-3 py-2 rounded-3 shadow-sm">
                            <i class="fa-regular fa-calendar me-1 text-primary"></i> Today: <span id="exec-today-lbl">{{ now()->format('d M Y') }}</span>
                        </span>
                    </div>

                    <div class="card border-0 shadow-sm mb-3 rounded-4">
                        <div class="card-body">
                            <div class="row g-2 align-items-end">
                                <div class="col-12 col-md-3">
                                    <label class="form-label small fw-semibold">Outlet / Branch</label>
                                    <select id="exec-outlet" class="form-select form-select-sm">
                                        <option value="0">All Outlets</option>
                                        @foreach($outlets as $o)
                                            <option value="{{ $o->ID }}">{{ $o->Nama }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-6 col-md-2">
                                    <label class="form-label small fw-semibold">Date From (Top Ranking)</label>
                                    <input type="date" id="exec-from" class="form-control form-control-sm" value="{{ now()->subDays(29)->format('Y-m-d') }}">
                                </div>
                                <div class="col-6 col-md-2">
                                    <label class="form-label small fw-semibold">Date To</label>
                                    <input type="date" id="exec-to" class="form-control form-control-sm" value="{{ now()->format('Y-m-d') }}">
                                </div>
                                <div class="col-6 col-md-2">
                                    <label class="form-label small fw-semibold">Top List Limit</label>
                                    <select id="exec-limit" class="form-select form-select-sm">
                                        <option value="5">Top 5</option>
                                        <option value="10" selected>Top 10</option>
                                        <option value="20">Top 20</option>
                                        <option value="50">Top 50</option>
                                    </select>
                                </div>
                                <div class="col-6 col-md-3 d-flex gap-1">
                                    <button type="button" class="btn btn-primary btn-sm flex-grow-1" onclick="loadExecutiveDashboard()">
                                        <i class="fa-solid fa-rotate me-1"></i> Apply
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="setExecQuickRange(30)">30 Days</button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="setExecQuickRange(90)">90 Days</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- 4 KPI Cards --}}
                    <div class="row g-3 mb-4">
                        <div class="col-12 col-sm-6 col-xl-3">
                            <div class="card kpi-card kpi-bday" onclick="focusDashSection('panel-birthdays')">
                                <div class="card-body d-flex align-items-center gap-3">
                                    <div class="kpi-icon kpi-icon-bday"><i class="fa-solid fa-cake-candles"></i></div>
                                    <div>
                                        <div class="small fw-bold text-uppercase text-muted" style="font-size:11px;">Birthdays (D-1 to D+7)</div>
                                        <div class="h4 fw-bold mb-0" id="kpi-bday-count">0</div>
                                        <div class="small text-muted" id="kpi-bday-sub">0 birthdays today</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 col-xl-3">
                            <div class="card kpi-card kpi-spend" onclick="focusDashSection('panel-top-spend')">
                                <div class="card-body d-flex align-items-center gap-3">
                                    <div class="kpi-icon kpi-icon-spend"><i class="fa-solid fa-gem"></i></div>
                                    <div class="overflow-hidden">
                                        <div class="small fw-bold text-uppercase text-muted" style="font-size:11px;">Top Spend Member</div>
                                        <div class="h4 fw-bold mb-0 text-truncate" id="kpi-top-spend-val">Rp 0</div>
                                        <div class="small text-muted text-truncate" id="kpi-top-spend-name">-</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 col-xl-3">
                            <div class="card kpi-card kpi-qty" onclick="focusDashSection('panel-top-qty')">
                                <div class="card-body d-flex align-items-center gap-3">
                                    <div class="kpi-icon kpi-icon-qty"><i class="fa-solid fa-bag-shopping"></i></div>
                                    <div class="overflow-hidden">
                                        <div class="small fw-bold text-uppercase text-muted" style="font-size:11px;">Most Frequent Member</div>
                                        <div class="h4 fw-bold mb-0" id="kpi-top-qty-val">0x</div>
                                        <div class="small text-muted text-truncate" id="kpi-top-qty-name">-</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 col-xl-3">
                            <div class="card kpi-card kpi-active" onclick="focusDashSection('panel-active-members')">
                                <div class="card-body d-flex align-items-center gap-3">
                                    <div class="kpi-icon kpi-icon-active"><i class="fa-solid fa-users"></i></div>
                                    <div class="overflow-hidden">
                                        <div class="small fw-bold text-uppercase text-muted" style="font-size:11px;">Active Members (Period)</div>
                                        <div class="h4 fw-bold mb-0" id="kpi-active-count">0</div>
                                        <div class="small text-muted text-truncate" id="kpi-active-rev">Revenue: Rp 0</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Upcoming & Recent Birthdays --}}
                    <div class="dash-panel p-3" id="panel-birthdays">
                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                            <div>
                                <h3 class="h6 fw-bold mb-0"><i class="fa-solid fa-gift text-danger me-2"></i>Upcoming &amp; Recent Birthdays</h3>
                                <div class="small text-muted">Shows lifetime transaction value &amp; visit frequency to help determine promo or gift tiers.</div>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <select id="bday-show-limit" class="form-select form-select-sm" style="width: 80px;" onchange="renderBirthdaysTable()">
                                    <option value="10" selected>10</option>
                                    <option value="25">25</option>
                                    <option value="50">50</option>
                                    <option value="100">100</option>
                                </select>
                                <input type="text" id="bday-search" class="form-control form-control-sm" style="width: 190px;" placeholder="Search birthday member..." oninput="renderBirthdaysTable()">
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 small">
                                <thead class="table-light">
                                    <tr>
                                        <th>Member</th>
                                        <th>Phone / Contact</th>
                                        <th>Birth Date</th>
                                        <th>Birthday Status</th>
                                        <th class="text-end">Trans Qty</th>
                                        <th class="text-end">Lifetime Spend</th>
                                        <th>Promo Tier</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="exec-bday-tbody"></tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Top Spend & Most Frequent --}}
                    <div class="row g-3 mb-4">
                        <div class="col-12 col-lg-6">
                            <div class="dash-panel p-3 h-100 mb-0" id="panel-top-spend">
                                <h3 class="h6 fw-bold mb-3"><i class="fa-solid fa-trophy text-success me-2"></i>Top Spend Members</h3>
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0 small">
                                        <thead class="table-light"><tr><th>#</th><th>Member</th><th class="text-end">Qty</th><th class="text-end">Total Spend</th><th class="text-end">Action</th></tr></thead>
                                        <tbody id="exec-top-spend-tbody"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-lg-6">
                            <div class="dash-panel p-3 h-100 mb-0" id="panel-top-qty">
                                <h3 class="h6 fw-bold mb-3"><i class="fa-solid fa-fire text-primary me-2"></i>Most Frequent Members</h3>
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0 small">
                                        <thead class="table-light"><tr><th>#</th><th>Member</th><th class="text-end">Trans Qty</th><th class="text-end">Total Spend</th><th class="text-end">Action</th></tr></thead>
                                        <tbody id="exec-top-qty-tbody"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Active Members --}}
                    <div class="dash-panel p-3" id="panel-active-members">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                            <div>
                                <h3 class="h6 fw-bold mb-0"><i class="fa-solid fa-user-check text-warning me-2"></i>Active Members (Selected Period)</h3>
                                <div class="small text-muted">Members who transacted during the selected date range.</div>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <select id="active-show-limit" class="form-select form-select-sm" style="width: 80px;" onchange="renderActiveMembersTable()">
                                    <option value="10" selected>10</option>
                                    <option value="25">25</option>
                                    <option value="50">50</option>
                                    <option value="200">200</option>
                                </select>
                                <input type="text" id="active-search" class="form-control form-control-sm" style="width: 190px;" placeholder="Search active member..." oninput="renderActiveMembersTable()">
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 small">
                                <thead class="table-light">
                                    <tr><th>Member</th><th>Phone / Email</th><th class="text-end">Trans Qty</th><th class="text-end">Total Spend</th><th>Last Visit</th><th class="text-end">Actions</th></tr>
                                </thead>
                                <tbody id="exec-active-tbody"></tbody>
                            </table>
                        </div>
                    </div>
                </section>

                {{-- ==================== TAB 1: MEMBER LEVEL & POINTS ==================== --}}
                <section id="tab-levels" class="tab-panel d-none">
                    @if(!$user->isManagementAll())
                        <div class="alert alert-warning d-flex align-items-center gap-2 mb-3">
                            <i class="fa-solid fa-lock"></i>
                            <span>Read-only mode: Only <strong>Management (All Access)</strong> users can modify point rules and tier settings.</span>
                        </div>
                    @endif

                    <div class="row g-3 mb-4">
                        <div class="col-12 col-xl-6">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-header bg-white border-bottom py-3">
                                    <h2 class="h6 fw-bold mb-0"><i class="fa-solid fa-bolt text-warning me-2"></i>Quick Point Rule Setup</h2>
                                </div>
                                <div class="card-body">
                                    <form id="quick-setup-form">
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label class="form-label small fw-semibold">Member Tier</label>
                                                <select name="member_type_id" id="qs-tier" class="form-select"></select>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label small fw-semibold">Calculation Type</label>
                                                <select name="preset_type" id="qs-preset" class="form-select">
                                                    <option value="nominal">Type 1: Nominal Spend Step (e.g. Rp 10,000 = 1 Pt)</option>
                                                    <option value="percentage">Type 2: Percentage of Subtotal (e.g. 10%)</option>
                                                </select>
                                            </div>

                                            <div class="col-md-6 qs-nominal-field">
                                                <label class="form-label small fw-semibold">Spend Step (Rp)</label>
                                                <input type="number" name="spend_step" id="qs-spend-step" class="form-control" value="10000" min="1">
                                            </div>
                                            <div class="col-md-6 qs-nominal-field">
                                                <label class="form-label small fw-semibold">Points Earned per Step</label>
                                                <input type="number" step="0.01" name="point_per_step" id="qs-point-step" class="form-control" value="1" min="0.01">
                                            </div>

                                            <div class="col-md-6 qs-percent-field d-none">
                                                <label class="form-label small fw-semibold">Earn Percentage (%)</label>
                                                <input type="number" step="0.01" name="earn_percent" id="qs-earn-percent" class="form-control" value="10" min="0.01" max="100">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label small fw-semibold">Base Amount</label>
                                                <select name="base_amount" id="qs-base" class="form-select">
                                                    <option value="AFTER_DISCOUNT">After Discount</option>
                                                    <option value="SUBTOTAL">Subtotal</option>
                                                    <option value="TOTAL_INCL_TAX">Total Incl. Tax</option>
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label small fw-semibold">Minimum Transaction (Rp)</label>
                                                <input type="number" name="min_trans" id="qs-min-trans" class="form-control" value="0" min="0">
                                            </div>
                                            <div class="col-12">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" id="qs-deactivate" name="deactivate_other_tier" value="1" checked>
                                                    <label class="form-check-label small" for="qs-deactivate">
                                                        Deactivate existing active PURCHASE rules for this tier
                                                    </label>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="bg-slate-50 border rounded-3 p-3 mt-3">
                                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                                <div class="small fw-semibold text-slate-700"><i class="fa-solid fa-calculator me-1 text-primary"></i> Live Simulator</div>
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="small text-muted">Sample Bill (Rp):</span>
                                                    <input type="number" id="sim-amount" class="form-control form-control-sm" style="width: 130px;" value="125000">
                                                </div>
                                            </div>
                                            <div class="mt-2 small text-slate-600" id="sim-result">Estimated Earned: <strong>12 pts</strong></div>
                                        </div>

                                        {{-- Member Tier Modal --}}
<div class="modal fade" id="tierModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="tierModalTitle">Add Member Tier</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="tier-form">
                <div class="modal-body row g-3">
                    <input type="hidden" id="tm-id">
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Tier Name *</label>
                        <input type="text" id="tm-name" class="form-control" maxlength="30" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tier Level *</label>
                        <input type="number" id="tm-level" class="form-control" value="1" min="1" max="99" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Earn Multiplier (x) *</label>
                        <input type="number" step="0.01" id="tm-mult" class="form-control" value="1.00" min="0.1" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Point Value (Rp) *</label>
                        <input type="number" step="0.01" id="tm-pval" class="form-control" value="10000" min="0" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Redeem Value (Rp)</label>
                        <input type="number" step="0.01" id="tm-rval" class="form-control" value="1" min="0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Min Transaction (Rp)</label>
                        <input type="number" step="0.01" id="tm-mintrans" class="form-control" value="0" min="0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Upgrade Min Spend (Rp)</label>
                        <input type="number" step="0.01" id="tm-upspend" class="form-control" placeholder="Optional">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Upgrade Min Point</label>
                        <input type="number" step="0.01" id="tm-uppoint" class="form-control" placeholder="Optional">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Fee (Rp)</label>
                        <input type="number" step="0.01" id="tm-fee" class="form-control" value="0" min="0">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Valid (Mo)</label>
                        <input type="number" id="tm-valid" class="form-control" placeholder="Lifetime">
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="tm-active" checked>
                            <label class="form-check-label small fw-semibold" for="tm-active">Tier is Active</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                    @if($user->isManagementAll() || $user->isManagementLimited())
                        <button type="submit" class="btn btn-primary">Save Tier</button>
                    @endif
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Executive Member History Modal (Top 5 Favorite Items + Last 50 Transactions) --}}
<div class="modal fade" id="execHistoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-slate-900 text-white">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-clock-rotate-left me-2"></i>Member Insights: <span id="eh-title"></span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-3" id="eh-summary-cards"></div>
                <div class="row g-3">
                    <div class="col-12 col-md-5">
                        <h6 class="fw-bold small text-uppercase text-muted"><i class="fa-solid fa-star text-warning me-1"></i>Top 5 Favorite Menu Items</h6>
                        <ul class="list-group list-group-flush border rounded-3" id="eh-fav-list"></ul>
                    </div>
                    <div class="col-12 col-md-7">
                        <h6 class="fw-bold small text-uppercase text-muted"><i class="fa-solid fa-receipt text-primary me-1"></i>Last 50 Transactions</h6>
                        <div class="table-responsive border rounded-3" style="max-height: 300px;">
                            <table class="table table-sm table-hover small mb-0">
                                <thead class="table-light"><tr><th>Receipt</th><th>Date</th><th>Outlet</th><th>Pay</th><th class="text-end">Total</th></tr></thead>
                                <tbody id="eh-tx-tbody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Send Promo Email Modal --}}
<div class="modal fade" id="promoEmailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-envelope text-primary me-2"></i>Send Promo Email</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="promo-email-form" enctype="multipart/form-data">
                <div class="modal-body row g-3">
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Recipient Email(s) *</label>
                        <input type="text" name="to_email" id="pe-to" class="form-control" placeholder="customer@example.com" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Subject *</label>
                        <input type="text" name="subject" id="pe-subject" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Message *</label>
                        <textarea name="body" id="pe-body" class="form-control" rows="4" required></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Attachment (Optional, max 5MB)</label>
                        <input type="file" name="attachment" id="pe-file" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-paper-plane me-1"></i> Send Email</button>
                </div>
            </form>
        </div>
    </div>
</div>

@if($user->isManagementAll())
                                            <button type="submit" class="btn btn-primary mt-3 w-100">
                                                <i class="fa-solid fa-check-circle me-1"></i> Apply Quick Point Rule
                                            </button>
                                        @endif
                                    </form>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-xl-6">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-header bg-white border-bottom py-3">
                                    <h2 class="h6 fw-bold mb-0"><i class="fa-solid fa-coins text-primary me-2"></i>Redeem &amp; Tier Multiplier Settings</h2>
                                </div>
                                <div class="card-body">
                                    <form id="point-setting-form">
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label class="form-label small fw-semibold">Member Tier</label>
                                                <select name="member_type_id" id="ps-tier" class="form-select"></select>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label small fw-semibold">Earn Multiplier (x)</label>
                                                <input type="number" step="0.1" name="earn_multiplier" id="ps-mult" class="form-control" value="1">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label small fw-semibold">Point Value (Rp / Pt)</label>
                                                <input type="number" step="0.01" name="point_value" id="ps-val" class="form-control" value="1">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label small fw-semibold">Redeem Value (Rp / Pt)</label>
                                                <input type="number" step="0.01" name="r_point_value" id="ps-rval" class="form-control" value="1">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label small fw-semibold">Min Redeem Pt</label>
                                                <input type="number" name="min_redeem_point" id="ps-min" class="form-control" value="10">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label small fw-semibold">Max Redeem (%)</label>
                                                <input type="number" name="max_redeem_percent" id="ps-max" class="form-control" value="100">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label small fw-semibold">Expiry (Months)</label>
                                                <input type="number" name="default_expiry_months" id="ps-exp" class="form-control" value="12">
                                            </div>
                                        </div>
                                        {{-- Member Tier Modal --}}
<div class="modal fade" id="tierModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="tierModalTitle">Add Member Tier</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="tier-form">
                <div class="modal-body row g-3">
                    <input type="hidden" id="tm-id">
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Tier Name *</label>
                        <input type="text" id="tm-name" class="form-control" maxlength="30" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tier Level *</label>
                        <input type="number" id="tm-level" class="form-control" value="1" min="1" max="99" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Earn Multiplier (x) *</label>
                        <input type="number" step="0.01" id="tm-mult" class="form-control" value="1.00" min="0.1" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Point Value (Rp) *</label>
                        <input type="number" step="0.01" id="tm-pval" class="form-control" value="10000" min="0" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Redeem Value (Rp)</label>
                        <input type="number" step="0.01" id="tm-rval" class="form-control" value="1" min="0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Min Transaction (Rp)</label>
                        <input type="number" step="0.01" id="tm-mintrans" class="form-control" value="0" min="0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Upgrade Min Spend (Rp)</label>
                        <input type="number" step="0.01" id="tm-upspend" class="form-control" placeholder="Optional">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Upgrade Min Point</label>
                        <input type="number" step="0.01" id="tm-uppoint" class="form-control" placeholder="Optional">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Fee (Rp)</label>
                        <input type="number" step="0.01" id="tm-fee" class="form-control" value="0" min="0">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Valid (Mo)</label>
                        <input type="number" id="tm-valid" class="form-control" placeholder="Lifetime">
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="tm-active" checked>
                            <label class="form-check-label small fw-semibold" for="tm-active">Tier is Active</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                    @if($user->isManagementAll() || $user->isManagementLimited())
                        <button type="submit" class="btn btn-primary">Save Tier</button>
                    @endif
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Executive Member History Modal (Top 5 Favorite Items + Last 50 Transactions) --}}
<div class="modal fade" id="execHistoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-slate-900 text-white">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-clock-rotate-left me-2"></i>Member Insights: <span id="eh-title"></span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-3" id="eh-summary-cards"></div>
                <div class="row g-3">
                    <div class="col-12 col-md-5">
                        <h6 class="fw-bold small text-uppercase text-muted"><i class="fa-solid fa-star text-warning me-1"></i>Top 5 Favorite Menu Items</h6>
                        <ul class="list-group list-group-flush border rounded-3" id="eh-fav-list"></ul>
                    </div>
                    <div class="col-12 col-md-7">
                        <h6 class="fw-bold small text-uppercase text-muted"><i class="fa-solid fa-receipt text-primary me-1"></i>Last 50 Transactions</h6>
                        <div class="table-responsive border rounded-3" style="max-height: 300px;">
                            <table class="table table-sm table-hover small mb-0">
                                <thead class="table-light"><tr><th>Receipt</th><th>Date</th><th>Outlet</th><th>Pay</th><th class="text-end">Total</th></tr></thead>
                                <tbody id="eh-tx-tbody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Send Promo Email Modal --}}
<div class="modal fade" id="promoEmailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-envelope text-primary me-2"></i>Send Promo Email</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="promo-email-form" enctype="multipart/form-data">
                <div class="modal-body row g-3">
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Recipient Email(s) *</label>
                        <input type="text" name="to_email" id="pe-to" class="form-control" placeholder="customer@example.com" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Subject *</label>
                        <input type="text" name="subject" id="pe-subject" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Message *</label>
                        <textarea name="body" id="pe-body" class="form-control" rows="4" required></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Attachment (Optional, max 5MB)</label>
                        <input type="file" name="attachment" id="pe-file" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-paper-plane me-1"></i> Send Email</button>
                </div>
            </form>
        </div>
    </div>
</div>

@if($user->isManagementAll())
                                            <button type="submit" class="btn btn-outline-primary mt-3 w-100">
                                                <i class="fa-solid fa-floppy-disk me-1"></i> Save Point Settings
                                            </button>
                                        @endif
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                            <h2 class="h6 fw-bold mb-0">Active &amp; Historical Point Rules</h2>
                            <button type="button" class="btn btn-sm btn-light border" onclick="loadMemberLevels()"><i class="fa-solid fa-rotate"></i> Refresh</button>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 small">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Tier</th>
                                        <th>Rule Name</th>
                                        <th>Calc Type</th>
                                        <th>Formula</th>
                                        <th>Min Trans</th>
                                        <th>Status</th>
                                        {{-- Member Tier Modal --}}
<div class="modal fade" id="tierModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="tierModalTitle">Add Member Tier</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="tier-form">
                <div class="modal-body row g-3">
                    <input type="hidden" id="tm-id">
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Tier Name *</label>
                        <input type="text" id="tm-name" class="form-control" maxlength="30" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tier Level *</label>
                        <input type="number" id="tm-level" class="form-control" value="1" min="1" max="99" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Earn Multiplier (x) *</label>
                        <input type="number" step="0.01" id="tm-mult" class="form-control" value="1.00" min="0.1" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Point Value (Rp) *</label>
                        <input type="number" step="0.01" id="tm-pval" class="form-control" value="10000" min="0" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Redeem Value (Rp)</label>
                        <input type="number" step="0.01" id="tm-rval" class="form-control" value="1" min="0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Min Transaction (Rp)</label>
                        <input type="number" step="0.01" id="tm-mintrans" class="form-control" value="0" min="0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Upgrade Min Spend (Rp)</label>
                        <input type="number" step="0.01" id="tm-upspend" class="form-control" placeholder="Optional">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Upgrade Min Point</label>
                        <input type="number" step="0.01" id="tm-uppoint" class="form-control" placeholder="Optional">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Fee (Rp)</label>
                        <input type="number" step="0.01" id="tm-fee" class="form-control" value="0" min="0">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Valid (Mo)</label>
                        <input type="number" id="tm-valid" class="form-control" placeholder="Lifetime">
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="tm-active" checked>
                            <label class="form-check-label small fw-semibold" for="tm-active">Tier is Active</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                    @if($user->isManagementAll() || $user->isManagementLimited())
                        <button type="submit" class="btn btn-primary">Save Tier</button>
                    @endif
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Executive Member History Modal (Top 5 Favorite Items + Last 50 Transactions) --}}
<div class="modal fade" id="execHistoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-slate-900 text-white">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-clock-rotate-left me-2"></i>Member Insights: <span id="eh-title"></span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-3" id="eh-summary-cards"></div>
                <div class="row g-3">
                    <div class="col-12 col-md-5">
                        <h6 class="fw-bold small text-uppercase text-muted"><i class="fa-solid fa-star text-warning me-1"></i>Top 5 Favorite Menu Items</h6>
                        <ul class="list-group list-group-flush border rounded-3" id="eh-fav-list"></ul>
                    </div>
                    <div class="col-12 col-md-7">
                        <h6 class="fw-bold small text-uppercase text-muted"><i class="fa-solid fa-receipt text-primary me-1"></i>Last 50 Transactions</h6>
                        <div class="table-responsive border rounded-3" style="max-height: 300px;">
                            <table class="table table-sm table-hover small mb-0">
                                <thead class="table-light"><tr><th>Receipt</th><th>Date</th><th>Outlet</th><th>Pay</th><th class="text-end">Total</th></tr></thead>
                                <tbody id="eh-tx-tbody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Send Promo Email Modal --}}
<div class="modal fade" id="promoEmailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-envelope text-primary me-2"></i>Send Promo Email</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="promo-email-form" enctype="multipart/form-data">
                <div class="modal-body row g-3">
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Recipient Email(s) *</label>
                        <input type="text" name="to_email" id="pe-to" class="form-control" placeholder="customer@example.com" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Subject *</label>
                        <input type="text" name="subject" id="pe-subject" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Message *</label>
                        <textarea name="body" id="pe-body" class="form-control" rows="4" required></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Attachment (Optional, max 5MB)</label>
                        <input type="file" name="attachment" id="pe-file" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-paper-plane me-1"></i> Send Email</button>
                </div>
            </form>
        </div>
    </div>
</div>

@if($user->isManagementAll())<th>Action</th>@endif
                                    </tr>
                                </thead>
                                <tbody id="rules-tbody"></tbody>
                            </table>
                        </div>
                    </div>
                </section>

                {{-- ==================== TAB 2: MEMBERS ==================== --}}
                <section id="tab-members" class="tab-panel d-none">
                    <div class="card border-0 shadow-sm mb-3">
                        <div class="card-body">
                            <div class="row g-2 align-items-end">
                                <div class="col-12 col-md-4">
                                    <label class="form-label small fw-semibold">Search Member</label>
                                    <div class="input-group">
                                        <input type="text" id="member-search-q" class="form-control" placeholder="Search by Member No, Name, Phone, or Email...">
                                        <button type="button" class="btn btn-outline-secondary" id="clear-member-search" title="Clear Search">
                                            <i class="fa-solid fa-xmark"></i> Clear
                                        </button>
                                    </div>
                                </div>
                                <div class="col-12 col-md-4">
                                    <label class="form-label small fw-semibold">Filter Outlet</label>
                                    <select id="member-filter-outlet" class="form-select">
                                        <option value="0">All Accessible Outlets</option>
                                        @foreach($outlets as $o)
                                            <option value="{{ $o->ID }}">{{ $o->Nama }} ({{ $o->Kode }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 col-md-4 d-flex gap-2">
                                    <button type="button" class="btn btn-primary flex-grow-1" onclick="loadMembers(1)">
                                        <i class="fa-solid fa-magnifying-glass me-1"></i> Search
                                    </button>
                                    <button type="button" class="btn btn-outline-success" onclick="exportMembersCsv()" title="Export Members CSV">
                                        <i class="fa-solid fa-file-csv me-1"></i> Export
                                    </button>
                                    <button type="button" class="btn btn-success" onclick="openMemberModal()">
                                        <i class="fa-solid fa-plus"></i> Add
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 small">
                                <thead class="table-light">
                                    <tr>
                                        <th>Member No</th>
                                        <th>Name</th>
                                        <th>Mobile / Email</th>
                                        <th>Outlet</th>
                                        <th>Tier</th>
                                        <th class="text-end">Points</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="members-tbody"></tbody>
                            </table>
                        </div>
                        <div class="card-footer bg-white d-flex justify-content-between align-items-center flex-wrap gap-2 py-2">
                            <div class="small text-muted" id="members-meta">Showing 0 members</div>
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-outline-secondary" id="members-prev">Prev</button>
                                <button type="button" class="btn btn-outline-secondary" id="members-next">Next</button>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- ==================== TAB 3: OUTLETS & BRANDS ==================== --}}
                <section id="tab-outlets" class="tab-panel d-none">
                    <div class="row g-3">
                        <div class="col-12 col-lg-4">
                            <div class="card border-0 shadow-sm">
                                <div class="card-header bg-white py-3 fw-bold">Brands (View Only)</div>
                                <ul class="list-group list-group-flush" id="brands-list"></ul>
                            </div>
                        </div>
                        <div class="col-12 col-lg-8">
                            <div class="card border-0 shadow-sm">
                                <div class="card-header bg-white py-3 fw-bold">Accessible Outlets</div>
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0 small">
                                        <thead class="table-light">
                                            <tr><th>ID</th><th>Code</th><th>Outlet Name</th><th>Brand</th><th>Phone</th></tr>
                                        </thead>
                                        <tbody id="outlets-tbody"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- ==================== TAB 5: MEMBER REPORTS (DreamPos-WebReport) ==================== --}}
                <section id="tab-reports" class="tab-panel d-none">
                    <div class="card border-0 shadow-sm mb-3">
                        <div class="card-body">
                            <div class="row g-2 align-items-end">
                                <div class="col-12 col-md-3">
                                    <label class="form-label small fw-semibold">Membership Report</label>
                                    <select id="rep-type" class="form-select form-select-sm" onchange="loadReport()">
                                        <option value="member_sales_summary">Member Sales Summary</option>
                                        <option value="member_sales_detail">Member Sales Detail</option>
                                        <option value="top_member_spending">Top Member Spending</option>
                                        <option value="top_member_visit">Top Member Visit</option>
                                        <option value="member_trans_point">Member Trans Point</option>
                                        <option value="member_tambahan_point">Member Bonus Point</option>
                                        <option value="member_pos_transaksi">Member POS Transactions</option>
                                        <option value="member_reward_point">Member Reward Point</option>
                                        <option value="member_point_edit">Point Adjustment History</option>
                                    </select>
                                </div>
                                <div class="col-6 col-md-2">
                                    <label class="form-label small fw-semibold">From Date</label>
                                    <input type="date" id="rep-from" class="form-control form-control-sm" value="{{ now()->subDays(30)->format('Y-m-d') }}">
                                </div>
                                <div class="col-6 col-md-2">
                                    <label class="form-label small fw-semibold">To Date</label>
                                    <input type="date" id="rep-to" class="form-control form-control-sm" value="{{ now()->format('Y-m-d') }}">
                                </div>
                                <div class="col-6 col-md-1">
                                    <label class="form-label small fw-semibold">Brand</label>
                                    <select id="rep-brand" class="form-select form-select-sm">
                                        <option value="0">All</option>
                                        @foreach($brands as $b)
                                            <option value="{{ $b->ID }}">{{ $b->Name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-6 col-md-2">
                                    <label class="form-label small fw-semibold">Outlet</label>
                                    <select id="rep-outlet" class="form-select form-select-sm">
                                        <option value="0">All Accessible</option>
                                        @foreach($outlets as $o)
                                            <option value="{{ $o->ID }}">{{ $o->Nama }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-6 col-md-1">
                                    <label class="form-label small fw-semibold">Member</label>
                                    <input type="text" id="rep-member" class="form-control form-control-sm" placeholder="No">
                                </div>
                                <div class="col-6 col-md-1 d-flex gap-1">
                                    <button type="button" class="btn btn-primary btn-sm flex-grow-1" onclick="loadReport()" title="Run Report">
                                        <i class="fa-solid fa-play"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-success btn-sm" onclick="exportReportCsv()" title="Export CSV">
                                        <i class="fa-solid fa-file-csv"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()" title="Print">
                                        <i class="fa-solid fa-print"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mb-3" id="rep-summary-cards"></div>

                    <div class="card border-0 shadow-sm">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 small" id="rep-table">
                                <thead class="table-light" id="rep-thead"></thead>
                                <tbody id="rep-tbody"></tbody>
                            </table>
                        </div>
                    </div>
                </section>

                {{-- ==================== TAB 7: MEMBER TIER (Management CRUD, Outlet Manager View-Only) ==================== --}}
                <section id="tab-tiers" class="tab-panel d-none">
                    @if($user->isOutletManager())
                        <div class="alert alert-info d-flex align-items-center gap-2 mb-3">
                            <i class="fa-solid fa-eye"></i>
                            <span>View-only mode: Outlet Managers can view Member Tiers, while Management users can create or modify them.</span>
                        </div>
                    @endif
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <div>
                            <h2 class="h6 fw-bold mb-0">Member Tier Master</h2>
                            <div class="small text-muted">Click any row to view details{{ ($user->isManagementAll() || $user->isManagementLimited()) ? ' or edit tier configuration' : '' }}.</div>
                        </div>
                        @if($user->isManagementAll() || $user->isManagementLimited())
                            <button type="button" class="btn btn-primary btn-sm" onclick="openTierModal()">
                                <i class="fa-solid fa-plus me-1"></i> Add Member Tier
                            </button>
                        @endif
                    </div>
                    <div class="card border-0 shadow-sm">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 small">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Tier Name</th>
                                        <th>Level</th>
                                        <th>Multiplier</th>
                                        <th class="text-end">Point Value</th>
                                        <th class="text-end">Redeem Value</th>
                                        <th class="text-end">Min Trans</th>
                                        <th>Status</th>
                                        @if($user->isManagementAll() || $user->isManagementLimited())<th class="text-end">Actions</th>@endif
                                    </tr>
                                </thead>
                                <tbody id="tiers-tbody"></tbody>
                            </table>
                        </div>
                    </div>
                </section>

                {{-- Member Tier Modal --}}
<div class="modal fade" id="tierModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="tierModalTitle">Add Member Tier</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="tier-form">
                <div class="modal-body row g-3">
                    <input type="hidden" id="tm-id">
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Tier Name *</label>
                        <input type="text" id="tm-name" class="form-control" maxlength="30" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tier Level *</label>
                        <input type="number" id="tm-level" class="form-control" value="1" min="1" max="99" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Earn Multiplier (x) *</label>
                        <input type="number" step="0.01" id="tm-mult" class="form-control" value="1.00" min="0.1" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Point Value (Rp) *</label>
                        <input type="number" step="0.01" id="tm-pval" class="form-control" value="10000" min="0" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Redeem Value (Rp)</label>
                        <input type="number" step="0.01" id="tm-rval" class="form-control" value="1" min="0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Min Transaction (Rp)</label>
                        <input type="number" step="0.01" id="tm-mintrans" class="form-control" value="0" min="0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Upgrade Min Spend (Rp)</label>
                        <input type="number" step="0.01" id="tm-upspend" class="form-control" placeholder="Optional">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Upgrade Min Point</label>
                        <input type="number" step="0.01" id="tm-uppoint" class="form-control" placeholder="Optional">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Fee (Rp)</label>
                        <input type="number" step="0.01" id="tm-fee" class="form-control" value="0" min="0">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Valid (Mo)</label>
                        <input type="number" id="tm-valid" class="form-control" placeholder="Lifetime">
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="tm-active" checked>
                            <label class="form-check-label small fw-semibold" for="tm-active">Tier is Active</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                    @if($user->isManagementAll() || $user->isManagementLimited())
                        <button type="submit" class="btn btn-primary">Save Tier</button>
                    @endif
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Executive Member History Modal (Top 5 Favorite Items + Last 50 Transactions) --}}
<div class="modal fade" id="execHistoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-slate-900 text-white">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-clock-rotate-left me-2"></i>Member Insights: <span id="eh-title"></span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-3" id="eh-summary-cards"></div>
                <div class="row g-3">
                    <div class="col-12 col-md-5">
                        <h6 class="fw-bold small text-uppercase text-muted"><i class="fa-solid fa-star text-warning me-1"></i>Top 5 Favorite Menu Items</h6>
                        <ul class="list-group list-group-flush border rounded-3" id="eh-fav-list"></ul>
                    </div>
                    <div class="col-12 col-md-7">
                        <h6 class="fw-bold small text-uppercase text-muted"><i class="fa-solid fa-receipt text-primary me-1"></i>Last 50 Transactions</h6>
                        <div class="table-responsive border rounded-3" style="max-height: 300px;">
                            <table class="table table-sm table-hover small mb-0">
                                <thead class="table-light"><tr><th>Receipt</th><th>Date</th><th>Outlet</th><th>Pay</th><th class="text-end">Total</th></tr></thead>
                                <tbody id="eh-tx-tbody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Send Promo Email Modal --}}
<div class="modal fade" id="promoEmailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-envelope text-primary me-2"></i>Send Promo Email</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="promo-email-form" enctype="multipart/form-data">
                <div class="modal-body row g-3">
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Recipient Email(s) *</label>
                        <input type="text" name="to_email" id="pe-to" class="form-control" placeholder="customer@example.com" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Subject *</label>
                        <input type="text" name="subject" id="pe-subject" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Message *</label>
                        <textarea name="body" id="pe-body" class="form-control" rows="4" required></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Attachment (Optional, max 5MB)</label>
                        <input type="file" name="attachment" id="pe-file" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-paper-plane me-1"></i> Send Email</button>
                </div>
            </form>
        </div>
    </div>
</div>

@if($user->isManagementAll())
                    {{-- ==================== TAB 6: BRANCH USERS (SOFT DELETE) ==================== --}}
                    <section id="tab-users" class="tab-panel d-none">
                        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                            <div>
                                <h2 class="h6 fw-bold mb-0">Branch User Access Control</h2>
                                <div class="small text-muted">Deleted users are soft-deleted (marked inactive) and can be restored anytime.</div>
                            </div>
                            <button type="button" class="btn btn-primary btn-sm" onclick="openUserModal()">
                                <i class="fa-solid fa-user-plus me-1"></i> Add Branch User
                            </button>
                        </div>
                        <div class="card border-0 shadow-sm">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0 small">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Username</th>
                                            <th>Full Name</th>
                                            <th>Email</th>
                                            <th>Role</th>
                                            <th>Assigned Outlets</th>
                                            <th>Status</th>
                                            <th class="text-end">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="users-tbody"></tbody>
                                </table>
                            </div>
                        </div>
                    </section>
                @endif
            @else
                {{-- ==================== MEMBER PORTAL HOME ==================== --}}
                <section id="tab-member-home" class="tab-panel">
                    <div class="row g-3 mb-3" id="member-profile-cards">
                        <div class="col-12">
                            <div class="card border-0 shadow-sm">
                                <div class="card-body">Loading your membership profile...</div>
                            </div>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-12 col-lg-6">
                            <div class="card border-0 shadow-sm">
                                <div class="card-header bg-white fw-bold">Recent Transactions</div>
                                <div class="table-responsive">
                                    <table class="table table-sm mb-0 small">
                                        <thead class="table-light"><tr><th>Receipt</th><th>Date</th><th>Outlet</th><th class="text-end">Total</th><th class="text-end">Pts</th></tr></thead>
                                        <tbody id="member-own-sales"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-lg-6">
                            <div class="card border-0 shadow-sm">
                                <div class="card-header bg-white fw-bold">Point Ledger</div>
                                <div class="table-responsive">
                                    <table class="table table-sm mb-0 small">
                                        <thead class="table-light"><tr><th>Date</th><th>Type</th><th>Outlet</th><th class="text-end">Points</th></tr></thead>
                                        <tbody id="member-own-points"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            @endif

            {{-- ==================== TAB 4: REWARDS (SHARED STAFF & MEMBER) ==================== --}}
            <section id="tab-rewards" class="tab-panel d-none">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <h2 class="h6 fw-bold mb-0">Reward Catalog &amp; Outlet Availability</h2>
                        <button type="button" class="btn btn-sm btn-light border" onclick="loadRewards()"><i class="fa-solid fa-rotate"></i> Refresh</button>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th>Code</th>
                                    <th>Reward Name</th>
                                    <th>Type</th>
                                    <th class="text-end">Point Cost</th>
                                    <th>Status</th>
                                    <th>Available Outlets (Stock)</th>
                                </tr>
                            </thead>
                            <tbody id="rewards-tbody"></tbody>
                        </table>
                    </div>
                </div>
            </section>
        </main>
    </div>
</div>

{{-- Member Upsert Modal --}}
<div class="modal fade" id="memberModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="memberModalTitle">Add Member</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="member-form">
                <div class="modal-body row g-3">
                    <input type="hidden" name="member_no" id="m-no">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Full Name *</label>
                        <input type="text" name="name" id="m-name" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Mobile Number *</label>
                        <input type="text" name="mobile_no" id="m-mobile" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" name="email" id="m-email" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Gender</label>
                        <select name="sex" id="m-sex" class="form-select">
                            <option value="M">Male</option>
                            <option value="F">Female</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Home Outlet *</label>
                        <select name="outlet_id" id="m-outlet" class="form-select" required>
                            @foreach($outlets as $o)
                                <option value="{{ $o->ID }}">{{ $o->Nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Member Tier *</label>
                        <select name="member_type_id" id="m-tier" class="form-select" required></select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Address</label>
                        <input type="text" name="address" id="m-address" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Member</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Point Rule Detail & Edit Modal --}}
<div class="modal fade" id="ruleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="ruleModalTitle">Point Rule Detail</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="rule-form">
                <div class="modal-body row g-3">
                    <input type="hidden" id="rm-id">
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Rule Name *</label>
                        <input type="text" id="rm-name" class="form-control" maxlength="60" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Member Tier *</label>
                        <select id="rm-tier" class="form-select" required></select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Calculation Type *</label>
                        <select id="rm-calc" class="form-select" required>
                            <option value="PER_STEP">PER_STEP (Nominal Kelipatan)</option>
                            <option value="PERCENT">PERCENT (Persentase)</option>
                        </select>
                    </div>
                    <div class="col-md-6 rm-step-field">
                        <label class="form-label small fw-semibold">Spend Step (Rp)</label>
                        <input type="number" step="1" id="rm-step" class="form-control" min="0">
                    </div>
                    <div class="col-md-6 rm-step-field">
                        <label class="form-label small fw-semibold">Points per Step</label>
                        <input type="number" step="0.01" id="rm-pps" class="form-control" min="0">
                    </div>
                    <div class="col-md-12 rm-pct-field d-none">
                        <label class="form-label small fw-semibold">Earn Percentage (%)</label>
                        <input type="number" step="0.01" id="rm-pct" class="form-control" min="0" max="100">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Base Amount</label>
                        <select id="rm-base" class="form-select">
                            <option value="AFTER_DISCOUNT">AFTER_DISCOUNT</option>
                            <option value="SUBTOTAL">SUBTOTAL</option>
                            <option value="TOTAL_INCL_TAX">TOTAL_INCL_TAX</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Minimum Transaction (Rp)</label>
                        <input type="number" step="1" id="rm-min" class="form-control" min="0">
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="rm-active">
                            <label class="form-check-label small fw-semibold" for="rm-active">Rule is Active</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                    {{-- Member Tier Modal --}}
<div class="modal fade" id="tierModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="tierModalTitle">Add Member Tier</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="tier-form">
                <div class="modal-body row g-3">
                    <input type="hidden" id="tm-id">
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Tier Name *</label>
                        <input type="text" id="tm-name" class="form-control" maxlength="30" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tier Level *</label>
                        <input type="number" id="tm-level" class="form-control" value="1" min="1" max="99" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Earn Multiplier (x) *</label>
                        <input type="number" step="0.01" id="tm-mult" class="form-control" value="1.00" min="0.1" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Point Value (Rp) *</label>
                        <input type="number" step="0.01" id="tm-pval" class="form-control" value="10000" min="0" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Redeem Value (Rp)</label>
                        <input type="number" step="0.01" id="tm-rval" class="form-control" value="1" min="0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Min Transaction (Rp)</label>
                        <input type="number" step="0.01" id="tm-mintrans" class="form-control" value="0" min="0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Upgrade Min Spend (Rp)</label>
                        <input type="number" step="0.01" id="tm-upspend" class="form-control" placeholder="Optional">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Upgrade Min Point</label>
                        <input type="number" step="0.01" id="tm-uppoint" class="form-control" placeholder="Optional">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Fee (Rp)</label>
                        <input type="number" step="0.01" id="tm-fee" class="form-control" value="0" min="0">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Valid (Mo)</label>
                        <input type="number" id="tm-valid" class="form-control" placeholder="Lifetime">
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="tm-active" checked>
                            <label class="form-check-label small fw-semibold" for="tm-active">Tier is Active</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                    @if($user->isManagementAll() || $user->isManagementLimited())
                        <button type="submit" class="btn btn-primary">Save Tier</button>
                    @endif
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Executive Member History Modal (Top 5 Favorite Items + Last 50 Transactions) --}}
<div class="modal fade" id="execHistoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-slate-900 text-white">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-clock-rotate-left me-2"></i>Member Insights: <span id="eh-title"></span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-3" id="eh-summary-cards"></div>
                <div class="row g-3">
                    <div class="col-12 col-md-5">
                        <h6 class="fw-bold small text-uppercase text-muted"><i class="fa-solid fa-star text-warning me-1"></i>Top 5 Favorite Menu Items</h6>
                        <ul class="list-group list-group-flush border rounded-3" id="eh-fav-list"></ul>
                    </div>
                    <div class="col-12 col-md-7">
                        <h6 class="fw-bold small text-uppercase text-muted"><i class="fa-solid fa-receipt text-primary me-1"></i>Last 50 Transactions</h6>
                        <div class="table-responsive border rounded-3" style="max-height: 300px;">
                            <table class="table table-sm table-hover small mb-0">
                                <thead class="table-light"><tr><th>Receipt</th><th>Date</th><th>Outlet</th><th>Pay</th><th class="text-end">Total</th></tr></thead>
                                <tbody id="eh-tx-tbody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Send Promo Email Modal --}}
<div class="modal fade" id="promoEmailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-envelope text-primary me-2"></i>Send Promo Email</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="promo-email-form" enctype="multipart/form-data">
                <div class="modal-body row g-3">
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Recipient Email(s) *</label>
                        <input type="text" name="to_email" id="pe-to" class="form-control" placeholder="customer@example.com" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Subject *</label>
                        <input type="text" name="subject" id="pe-subject" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Message *</label>
                        <textarea name="body" id="pe-body" class="form-control" rows="4" required></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Attachment (Optional, max 5MB)</label>
                        <input type="file" name="attachment" id="pe-file" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-paper-plane me-1"></i> Send Email</button>
                </div>
            </form>
        </div>
    </div>
</div>

@if($user->isManagementAll())
                        <button type="submit" class="btn btn-primary">Update Rule</button>
                    @endif
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Member History Modal --}}
<div class="modal fade" id="historyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Member History: <span id="hist-member-no"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <h6 class="fw-bold small text-uppercase text-muted">Sales Transactions</h6>
                <div class="table-responsive mb-3">
                    <table class="table table-sm table-bordered small mb-0">
                        <thead class="table-light"><tr><th>Receipt</th><th>Date</th><th>Outlet</th><th class="text-end">Total</th><th class="text-end">Pts</th><th>Payment</th></tr></thead>
                        <tbody id="hist-sales-tbody"></tbody>
                    </table>
                </div>
                <h6 class="fw-bold small text-uppercase text-muted">Point Movements</h6>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered small mb-0">
                        <thead class="table-light"><tr><th>Date</th><th>Ref</th><th>Type</th><th>Outlet</th><th class="text-end">Points</th><th>Notes</th></tr></thead>
                        <tbody id="hist-points-tbody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Member Tier Modal --}}
<div class="modal fade" id="tierModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="tierModalTitle">Add Member Tier</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="tier-form">
                <div class="modal-body row g-3">
                    <input type="hidden" id="tm-id">
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Tier Name *</label>
                        <input type="text" id="tm-name" class="form-control" maxlength="30" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tier Level *</label>
                        <input type="number" id="tm-level" class="form-control" value="1" min="1" max="99" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Earn Multiplier (x) *</label>
                        <input type="number" step="0.01" id="tm-mult" class="form-control" value="1.00" min="0.1" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Point Value (Rp) *</label>
                        <input type="number" step="0.01" id="tm-pval" class="form-control" value="10000" min="0" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Redeem Value (Rp)</label>
                        <input type="number" step="0.01" id="tm-rval" class="form-control" value="1" min="0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Min Transaction (Rp)</label>
                        <input type="number" step="0.01" id="tm-mintrans" class="form-control" value="0" min="0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Upgrade Min Spend (Rp)</label>
                        <input type="number" step="0.01" id="tm-upspend" class="form-control" placeholder="Optional">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Upgrade Min Point</label>
                        <input type="number" step="0.01" id="tm-uppoint" class="form-control" placeholder="Optional">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Fee (Rp)</label>
                        <input type="number" step="0.01" id="tm-fee" class="form-control" value="0" min="0">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Valid (Mo)</label>
                        <input type="number" id="tm-valid" class="form-control" placeholder="Lifetime">
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="tm-active" checked>
                            <label class="form-check-label small fw-semibold" for="tm-active">Tier is Active</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                    @if($user->isManagementAll() || $user->isManagementLimited())
                        <button type="submit" class="btn btn-primary">Save Tier</button>
                    @endif
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Executive Member History Modal (Top 5 Favorite Items + Last 50 Transactions) --}}
<div class="modal fade" id="execHistoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-slate-900 text-white">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-clock-rotate-left me-2"></i>Member Insights: <span id="eh-title"></span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-3" id="eh-summary-cards"></div>
                <div class="row g-3">
                    <div class="col-12 col-md-5">
                        <h6 class="fw-bold small text-uppercase text-muted"><i class="fa-solid fa-star text-warning me-1"></i>Top 5 Favorite Menu Items</h6>
                        <ul class="list-group list-group-flush border rounded-3" id="eh-fav-list"></ul>
                    </div>
                    <div class="col-12 col-md-7">
                        <h6 class="fw-bold small text-uppercase text-muted"><i class="fa-solid fa-receipt text-primary me-1"></i>Last 50 Transactions</h6>
                        <div class="table-responsive border rounded-3" style="max-height: 300px;">
                            <table class="table table-sm table-hover small mb-0">
                                <thead class="table-light"><tr><th>Receipt</th><th>Date</th><th>Outlet</th><th>Pay</th><th class="text-end">Total</th></tr></thead>
                                <tbody id="eh-tx-tbody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Send Promo Email Modal --}}
<div class="modal fade" id="promoEmailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-envelope text-primary me-2"></i>Send Promo Email</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="promo-email-form" enctype="multipart/form-data">
                <div class="modal-body row g-3">
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Recipient Email(s) *</label>
                        <input type="text" name="to_email" id="pe-to" class="form-control" placeholder="customer@example.com" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Subject *</label>
                        <input type="text" name="subject" id="pe-subject" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Message *</label>
                        <textarea name="body" id="pe-body" class="form-control" rows="4" required></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Attachment (Optional, max 5MB)</label>
                        <input type="file" name="attachment" id="pe-file" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-paper-plane me-1"></i> Send Email</button>
                </div>
            </form>
        </div>
    </div>
</div>

@if($user->isManagementAll())
{{-- Branch User Modal --}}
<div class="modal fade" id="userModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="userModalTitle">Add Branch User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="user-form">
                <div class="modal-body row g-3">
                    <input type="hidden" id="u-id">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Username *</label>
                        <input type="text" id="u-username" class="form-control" required maxlength="20">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Full Name *</label>
                        <input type="text" id="u-fullname" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Email (for OTP) *</label>
                        <input type="email" id="u-email" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Password <span id="u-pass-hint" class="text-muted"></span></label>
                        <input type="password" id="u-password" class="form-control" minlength="6">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Role Type *</label>
                        <select id="u-role" class="form-select" required>
                            <option value="management_all">Management (All Access)</option>
                            <option value="management_limited">Management (Multi-Outlet)</option>
                            <option value="outlet_manager">Outlet Manager (1 Outlet)</option>
                            <option value="member">Member</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Report Access (rptf)</label>
                        <select id="u-rptf" class="form-select">
                            <option value="0">0 - Restricted (No Report)</option>
                            <option value="1">1 - Standard Report</option>
                            <option value="5">5 - Full Report</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">View Revenue (rptPriv)</label>
                        <select id="u-rptpriv" class="form-select">
                            <option value="1">1 - Allowed</option>
                            <option value="0">0 - Hide Revenue</option>
                        </select>
                    </div>
                    <div class="col-md-6 d-none" id="u-memberno-wrap">
                        <label class="form-label small fw-semibold">Linked Member No</label>
                        <input type="text" id="u-memberno" class="form-control" placeholder="e.g. 0291000052">
                    </div>
                    <div class="col-12 d-none" id="u-single-outlet-wrap">
                        <label class="form-label small fw-semibold">Assigned Single Outlet</label>
                        <select id="u-default-outlet" class="form-select"></select>
                    </div>
                    <div class="col-12 d-none" id="u-multi-outlet-wrap">
                        <label class="form-label small fw-semibold">Assigned Outlets (Multi-Select)</label>
                        <div id="u-outlets-checkboxes" class="border rounded-3 p-2 bg-light" style="max-height: 160px; overflow-y: auto;"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save User</button>
                </div>
            </form>
        </div>
    </div>
</div>
{{-- Branch Branding Modal --}}
<div class="modal fade" id="brandingModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-image me-2 text-primary"></i>Branch Logo &amp; Branding</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="branding-form" enctype="multipart/form-data">
                <div class="modal-body row g-3">
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Display Title</label>
                        <input type="text" name="brand_title" id="b-title" class="form-control" value="{{ $branding['brand_title'] }}" maxlength="80" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Upload Branch Logo (PNG, JPG, SVG, WEBP &bull; max 2MB)</label>
                        <input type="file" name="logo" id="b-logo" class="form-control" accept=".png,.jpg,.jpeg,.svg,.webp">
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-outline-danger btn-sm" onclick="resetBranding()">Reset Default</button>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Branding</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
const IS_MEMBER_ROLE = @json($user->isMemberRole());
const IS_MGMT_ALL = @json($user->isManagementAll());
const IS_MANAGEMENT = @json($user->isManagementAll() || $user->isManagementLimited());
const OWN_MEMBER_NO = @json($user->member_no);

let memberPage = 1;
let cachedReportRows = [];
let cachedRules = [];
let cachedTiers = [];
let cachedUsers = [];
let cachedAllOutlets = [];

$.ajaxSetup({
    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
});

function showAlert(msg, type = 'success') {
    const el = $('#portal-alert');
    el.removeClass('d-none alert-success alert-danger alert-warning alert-info').addClass('alert-' + type).text(msg);
    setTimeout(() => el.addClass('d-none'), 4500);
}

function fmtNum(n) {
    return new Intl.NumberFormat('en-US', { maximumFractionDigits: 2 }).format(Number(n || 0));
}

function esc(s) {
    return String(s ?? '').replace(/[&<>"']/g, m => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[m]));
}

const TAB_TITLES = {
    'exec-dashboard': 'Membership Executive Dashboard',
    'levels': 'Member Level & Point Rules',
    'tiers': 'Member Tier Management',
    'members': 'Members',
    'outlets': 'Outlets & Brands (View Only)',
    'rewards': 'Rewards & Outlet Availability',
    'reports': 'Member Transaction Report',
    'users': 'Branch Users & Access Control',
    'member-home': 'My Membership Profile'
};

$('#toggleReportsMenuBtn').on('click', function () {
    $('#desktopReportsMenu').slideToggle(150);
    $('#reportsChevron').toggleClass('fa-chevron-down fa-chevron-right');
});

$('.nav-tab-btn').on('click', function () {
    const tab = $(this).data('tab');
    const reportKey = $(this).data('report');
    $('.nav-tab-btn').removeClass('active bg-primary text-white').addClass('text-slate-300');
    if (reportKey) {
        $(`.nav-tab-btn[data-report="${reportKey}"]`).addClass('active bg-primary text-white').removeClass('text-slate-300');
        $('#rep-type').val(reportKey);
    } else {
        $(`.nav-tab-btn[data-tab="${tab}"]`).addClass('active bg-primary text-white').removeClass('text-slate-300');
    }
    $('.tab-panel').addClass('d-none');
    $('#tab-' + tab).removeClass('d-none');
    $('#page-title').text(reportKey ? $('#rep-type option:selected').text() : (TAB_TITLES[tab] || 'Dashboard'));

    if (tab === 'exec-dashboard') loadExecutiveDashboard();
    if (tab === 'levels') loadMemberLevels();
    if (tab === 'tiers') loadMemberTiers();
    if (tab === 'members') loadMembers(memberPage);
    if (tab === 'outlets') loadOutlets();
    if (tab === 'rewards') loadRewards();
    if (tab === 'reports') loadReport();
    if (tab === 'users') loadUsers();
    if (tab === 'member-home') loadMemberHome();
});

// ==================== 1. MEMBER LEVEL & POINTS ====================
function updateSimulator() {
    const bill = Number($('#sim-amount').val() || 0);
    const minTrans = Number($('#qs-min-trans').val() || 0);
    const preset = $('#qs-preset').val();
    let pts = 0;
    if (bill >= minTrans) {
        if (preset === 'nominal') {
            const step = Math.max(1, Number($('#qs-spend-step').val() || 1));
            const pps = Number($('#qs-point-step').val() || 0);
            pts = Math.floor(bill / step) * pps;
        } else {
            const pct = Number($('#qs-earn-percent').val() || 0);
            pts = Math.floor((bill * pct) / 100);
        }
    }
    $('#sim-result').html(`Estimated Earned: <strong>${fmtNum(pts)} pts</strong>`);
}

$('#qs-preset').on('change', function () {
    const isNom = $(this).val() === 'nominal';
    $('.qs-nominal-field').toggleClass('d-none', !isNom);
    $('.qs-percent-field').toggleClass('d-none', isNom);
    updateSimulator();
});
$('#sim-amount, #qs-spend-step, #qs-point-step, #qs-earn-percent, #qs-min-trans').on('input', updateSimulator);

function loadMemberLevels() {
    $.get('/portal-api/member-levels').done(res => {
        const tierOpts = (res.member_types || []).map(t => `<option value="${t.ID}">${esc(t.Name)} (${t.EarnMultiplier}x)</option>`).join('');
        $('#qs-tier, #ps-tier, #m-tier, #rm-tier').html(tierOpts);
        cachedRules = res.point_rules || [];

        const settingsMap = {};
        (res.point_settings || []).forEach(s => { settingsMap[s.MemberTypeID] = s; });
        const fillSettings = () => {
            const s = settingsMap[$('#ps-tier').val()];
            if (s) {
                $('#ps-mult').val(s.EarnMultiplier ?? 1);
                $('#ps-val').val(s.PointValue ?? 1);
                $('#ps-rval').val(s.RPointValue ?? 1);
                $('#ps-min').val(s.MinRedeemPoint ?? 10);
                $('#ps-max').val(s.MaxRedeemPercent ?? 100);
                $('#ps-exp').val(s.DefaultExpiryMonths ?? 12);
            }
        };
        $('#ps-tier').off('change').on('change', fillSettings);
        fillSettings();

        const rows = (res.point_rules || []).map(r => {
            const formula = r.CalcType === 'PERCENT'
                ? `${r.EarnPercent}% of ${r.BaseAmount}`
                : `Rp ${fmtNum(r.SpendStep)} = ${r.PointPerStep} pt (${r.BaseAmount})`;
            const badge = Number(r.IsActive) === 1
                ? '<span class="badge bg-success-subtle text-success">Active</span>'
                : '<span class="badge bg-secondary-subtle text-secondary">Inactive</span>';
            const btn = res.can_edit
                ? `<td onclick="event.stopPropagation()"><button class="btn btn-xs btn-outline-primary btn-sm" onclick="toggleRule(${r.RuleID})">Toggle</button></td>`
                : '';
            return `<tr style="cursor:pointer;" onclick="openRuleModal(${r.RuleID})" title="Click row to view / edit rule">
                <td>#${r.RuleID}</td>
                <td>${esc(r.TierName || r.MemberTypeID)}</td>
                <td class="fw-semibold">${esc(r.RuleName)}</td>
                <td><span class="badge bg-light text-dark border">${esc(r.CalcType)}</span></td>
                <td>${esc(formula)}</td>
                <td>Rp ${fmtNum(r.MinTrans)}</td>
                <td>${badge}</td>
                ${btn}
            </tr>`;
        }).join('');
        $('#rules-tbody').html(rows || '<tr><td colspan="8" class="text-center text-muted py-4">No point rules found.</td></tr>');
    }).fail(xhr => showAlert(xhr.responseJSON?.message || 'Failed to load point rules.', 'danger'));
}

$('#quick-setup-form').on('submit', function (e) {
    e.preventDefault();
    $.post('/portal-api/point-quick-setup', $(this).serialize())
        .done(res => { showAlert(res.message); loadMemberLevels(); })
        .fail(xhr => showAlert(xhr.responseJSON?.message || xhr.responseJSON?.error || 'Failed to apply quick rule.', 'danger'));
});

$('#point-setting-form').on('submit', function (e) {
    e.preventDefault();
    $.post('/portal-api/point-settings', $(this).serialize())
        .done(res => { showAlert(res.message); loadMemberLevels(); })
        .fail(xhr => showAlert(xhr.responseJSON?.message || 'Failed to save settings.', 'danger'));
});

function toggleRule(ruleId) {
    $.ajax({ url: `/portal-api/point-rules/${ruleId}/toggle`, method: 'PATCH' })
        .done(res => { showAlert(res.message); loadMemberLevels(); })
        .fail(xhr => showAlert(xhr.responseJSON?.message || 'Failed to toggle rule.', 'danger'));
}

function syncRuleModalCalcFields() {
    const isPct = $('#rm-calc').val() === 'PERCENT';
    $('.rm-step-field').toggleClass('d-none', isPct);
    $('.rm-pct-field').toggleClass('d-none', !isPct);
}
$('#rm-calc').on('change', syncRuleModalCalcFields);

function openRuleModal(ruleId) {
    const r = cachedRules.find(x => Number(x.RuleID) === Number(ruleId));
    if (!r) return;
    $('#ruleModalTitle').text(`Point Rule #${r.RuleID}`);
    $('#rm-id').val(r.RuleID);
    $('#rm-name').val(r.RuleName || '');
    $('#rm-tier').val(r.MemberTypeID);
    $('#rm-calc').val(r.CalcType || 'PER_STEP');
    $('#rm-step').val(r.SpendStep ?? 0);
    $('#rm-pps').val(r.PointPerStep ?? 0);
    $('#rm-pct').val(r.EarnPercent ?? 0);
    $('#rm-base').val(r.BaseAmount || 'AFTER_DISCOUNT');
    $('#rm-min').val(r.MinTrans ?? 0);
    $('#rm-active').prop('checked', Number(r.IsActive) === 1);
    syncRuleModalCalcFields();
    $('#rule-form input, #rule-form select').prop('disabled', !IS_MGMT_ALL);
    new bootstrap.Modal(document.getElementById('ruleModal')).show();
}

$('#rule-form').on('submit', function (e) {
    e.preventDefault();
    const ruleId = $('#rm-id').val();
    $.ajax({
        url: `/portal-api/point-rules/${ruleId}`,
        method: 'PUT',
        data: {
            rule_name: $('#rm-name').val(),
            member_type_id: $('#rm-tier').val(),
            calc_type: $('#rm-calc').val(),
            base_amount: $('#rm-base').val(),
            spend_step: $('#rm-step').val(),
            point_per_step: $('#rm-pps').val(),
            earn_percent: $('#rm-pct').val(),
            min_trans: $('#rm-min').val(),
            is_active: $('#rm-active').is(':checked') ? 1 : 0
        }
    }).done(res => {
        bootstrap.Modal.getInstance(document.getElementById('ruleModal')).hide();
        showAlert(res.message);
        loadMemberLevels();
    }).fail(xhr => showAlert(xhr.responseJSON?.message || 'Failed to update rule.', 'danger'));
});

// ==================== 2. MEMBERS ====================
$('#clear-member-search').on('click', function () {
    $('#member-search-q').val('');
    loadMembers(1);
});
$('#member-search-q').on('keypress', function (e) {
    if (e.which === 13) loadMembers(1);
});

function exportMembersCsv() {
    const q = encodeURIComponent($('#member-search-q').val() || '');
    const outletId = encodeURIComponent($('#member-filter-outlet').val() || 0);
    window.location.href = `/portal-api/members/export?q=${q}&outlet_id=${outletId}`;
}

function loadMembers(page = 1) {
    memberPage = page;
    $.get('/portal-api/members', {
        q: $('#member-search-q').val(),
        outlet_id: $('#member-filter-outlet').val(),
        page: page,
        per_page: 20
    }).done(res => {
        if ($('#m-tier').children().length === 0 && res.tiers) {
            $('#m-tier').html(res.tiers.map(t => `<option value="${t.ID}">${esc(t.Name)}</option>`).join(''));
        }
        const rows = (res.members || []).map(m => `<tr style="cursor:pointer;" onclick='openMemberModal(${JSON.stringify(m)})' title="Click row to view / edit member">
            <td class="fw-semibold">${esc(m.Number)}</td>
            <td>${esc(m.Name)}</td>
            <td><div>${esc(m.MobileNo)}</div><div class="text-muted text-xs">${esc(m.Email)}</div></td>
            <td>${esc(m.OutletName || '-')}</td>
            <td><span class="badge bg-info-subtle text-dark">${esc(m.TierName || '-')}</span></td>
            <td class="text-end fw-bold text-primary">${fmtNum(m.Points)}</td>
            <td class="text-end text-nowrap" onclick="event.stopPropagation()">
                <button class="btn btn-sm btn-outline-secondary" onclick="viewHistory('${esc(m.Number)}')" title="History"><i class="fa-solid fa-clock-rotate-left"></i></button>
                <button class="btn btn-sm btn-outline-primary" onclick='openMemberModal(${JSON.stringify(m)})' title="Edit"><i class="fa-solid fa-pen"></i></button>
                <button class="btn btn-sm btn-outline-danger" onclick="deleteMember('${esc(m.Number)}')" title="Remove"><i class="fa-solid fa-trash"></i></button>
            </td>
        </tr>`).join('');
        $('#members-tbody').html(rows || '<tr><td colspan="7" class="text-center text-muted py-4">No members found.</td></tr>');
        $('#members-meta').text(`Page ${res.page} • Total ${res.total} members`);
        $('#members-prev').prop('disabled', res.page <= 1).off('click').on('click', () => loadMembers(res.page - 1));
        $('#members-next').prop('disabled', res.page * res.per_page >= res.total).off('click').on('click', () => loadMembers(res.page + 1));
    });
}

function openMemberModal(m = null) {
    $('#memberModalTitle').text(m ? `Edit Member (${m.Number})` : 'Register New Member');
    $('#m-no').val(m ? m.Number : '');
    $('#m-name').val(m ? m.Name : '');
    $('#m-mobile').val(m ? m.MobileNo : '');
    $('#m-email').val(m ? m.Email : '');
    $('#m-sex').val(m?.Sex === 'F' ? 'F' : 'M');
    if (m?.OutletID) $('#m-outlet').val(m.OutletID);
    if (m?.MemberTypeID) $('#m-tier').val(m.MemberTypeID);
    $('#m-address').val(m ? m.Address : '');
    new bootstrap.Modal(document.getElementById('memberModal')).show();
}

$('#member-form').on('submit', function (e) {
    e.preventDefault();
    $.post('/portal-api/members', $(this).serialize())
        .done(res => {
            bootstrap.Modal.getInstance(document.getElementById('memberModal')).hide();
            showAlert(res.message);
            loadMembers(memberPage);
        })
        .fail(xhr => showAlert(xhr.responseJSON?.message || xhr.responseJSON?.error || 'Failed to save member.', 'danger'));
});

function deleteMember(memberNo) {
    if (!confirm(`Deactivate / remove member ${memberNo}?`)) return;
    $.ajax({ url: `/portal-api/members/${encodeURIComponent(memberNo)}`, method: 'DELETE' })
        .done(res => { showAlert(res.message); loadMembers(memberPage); })
        .fail(xhr => showAlert(xhr.responseJSON?.error || 'Failed to remove member.', 'danger'));
}

function viewHistory(memberNo) {
    $('#hist-member-no').text(memberNo);
    $('#hist-sales-tbody, #hist-points-tbody').html('<tr><td colspan="6" class="text-center">Loading...</td></tr>');
    new bootstrap.Modal(document.getElementById('historyModal')).show();
    $.get(`/portal-api/members/${encodeURIComponent(memberNo)}/history`).done(res => {
        $('#hist-sales-tbody').html((res.sales || []).map(s => `<tr>
            <td>${esc(s.Number)}</td><td>${esc(s.TransDate)}</td><td>${esc(s.olName)}</td>
            <td class="text-end">${fmtNum(s.Total)}</td><td class="text-end">${fmtNum(s.getPoint)}</td><td>${esc(s.PayNm)}</td>
        </tr>`).join('') || '<tr><td colspan="6" class="text-center text-muted">No sales found.</td></tr>');

        $('#hist-points-tbody').html((res.points || []).map(p => `<tr>
            <td>${esc(p.TransDate)}</td><td>${esc(p.SalesNo)}</td><td>${esc(p.TrxType)}</td><td>${esc(p.OlName)}</td>
            <td class="text-end fw-bold">${fmtNum(p.PointGet)}</td><td>${esc(p.Notes)}</td>
        </tr>`).join('') || '<tr><td colspan="6" class="text-center text-muted">No point records found.</td></tr>');
    });
}

// ==================== 3. OUTLETS & BRANDS ====================
function loadOutlets() {
    $.get('/portal-api/outlets').done(res => {
        $('#brands-list').html((res.brands || []).map(b => `<li class="list-group-item d-flex justify-content-between"><span>${esc(b.Name)}</span><span class="text-muted">#${b.ID}</span></li>`).join('') || '<li class="list-group-item text-muted">No brands</li>');
        $('#outlets-tbody').html((res.outlets || []).map(o => `<tr>
            <td>#${o.ID}</td><td>${esc(o.Kode)}</td><td class="fw-semibold">${esc(o.Nama)}</td><td>${esc(o.BrandName || '-')}</td><td>${esc(o.Telp || '-')}</td>
        </tr>`).join('') || '<tr><td colspan="5" class="text-center text-muted">No outlets assigned.</td></tr>');
    });
}

// ==================== 4. REWARDS ====================
function loadRewards() {
    $.get('/portal-api/rewards-matrix').done(res => {
        const rows = (res.rewards || []).map(r => {
            const outlets = (r.outlets || []).map(o => `<span class="badge bg-light text-dark border me-1 mb-1">${esc(o.outlet_name)} (${o.qty})</span>`).join('');
            return `<tr>
                <td>${esc(r.gift_code)}</td>
                <td class="fw-semibold">${esc(r.gift_name)}</td>
                <td>${esc(r.type)}</td>
                <td class="text-end fw-bold text-primary">${fmtNum(r.point_cost)}</td>
                <td>${r.is_active ? '<span class="badge bg-success-subtle text-success">Active</span>' : '<span class="badge bg-secondary-subtle text-secondary">Inactive</span>'}</td>
                <td>${outlets || '<span class="text-muted">No stock in accessible outlets</span>'}</td>
            </tr>`;
        }).join('');
        $('#rewards-tbody').html(rows || '<tr><td colspan="6" class="text-center text-muted py-4">No rewards found.</td></tr>');
    });
}

// ==================== 5. MEMBER REPORTS (DreamPos-WebReport) ====================
function loadReport() {
    const type = $('#rep-type').val();
    $('#page-title').text($('#rep-type option:selected').text() || 'Membership Report');
    $.get('/portal-api/reports/member-transactions', {
        report_type: type,
        date_from: $('#rep-from').val(),
        date_to: $('#rep-to').val(),
        brand_id: $('#rep-brand').val(),
        outlet_id: $('#rep-outlet').val(),
        member_no: $('#rep-member').val()
    }).done(res => {
        cachedReportRows = res.rows || [];
        const canRev = res.can_view_revenue !== false;
        const revTxt = v => canRev ? fmtNum(v) : '<span class="text-muted">Restricted</span>';
        const s = res.summary || {};

        let cards = [];
        if (type === 'member_sales_summary') {
            cards = [['Members', fmtNum(s.total_members)], ['Transactions', fmtNum(s.total_trx)], ['Grand Total (Rp)', canRev ? fmtNum(s.grand_total) : 'Restricted'], ['Total Discount (Rp)', canRev ? fmtNum(s.total_disc) : 'Restricted']];
            $('#rep-thead').html('<tr><th>Member No</th><th>Name</th><th class="text-end">Trx</th><th class="text-end">Subtotal</th><th class="text-end">Tax</th><th class="text-end">Service</th><th class="text-end">Disc</th><th class="text-end">Total</th></tr>');
            $('#rep-tbody').html(cachedReportRows.map(r => `<tr>
                <td class="fw-semibold">${esc(r.Number)}</td><td>${esc(r.Name)}</td><td class="text-end">${fmtNum(r.TrxCount)}</td>
                <td class="text-end">${revTxt(r.Subtotal)}</td><td class="text-end">${revTxt(r.Tax)}</td><td class="text-end">${revTxt(r.Service)}</td>
                <td class="text-end">${revTxt(r.Disc)}</td><td class="text-end fw-bold">${revTxt(r.Total)}</td>
            </tr>`).join('') || '<tr><td colspan="8" class="text-center text-muted py-4">No data in range.</td></tr>');
        } else if (type === 'member_sales_detail') {
            cards = [['Line Items', fmtNum(s.total_rows)], ['Total Qty', fmtNum(s.total_qty)], ['Item Total (Rp)', canRev ? fmtNum(s.grand_total) : 'Restricted'], ['Unique Members', fmtNum(s.unique_members)]];
            $('#rep-thead').html('<tr><th>Member No</th><th>Name</th><th>Sales No</th><th>Date</th><th>Outlet</th><th>Item</th><th class="text-end">Qty</th><th class="text-end">Item Total</th></tr>');
            $('#rep-tbody').html(cachedReportRows.map(r => `<tr>
                <td class="fw-semibold">${esc(r.Number)}</td><td>${esc(r.Name)}</td><td>${esc(r.SalesNo)}</td>
                <td>${esc(r.TransDate)}</td><td>${esc(r.OutletName)}</td><td>${esc(r.ItemName)}</td>
                <td class="text-end">${fmtNum(r.Qty)}</td><td class="text-end fw-bold">${revTxt(r.ItemTotal)}</td>
            </tr>`).join('') || '<tr><td colspan="8" class="text-center text-muted py-4">No data in range.</td></tr>');
        } else if (type === 'top_member_spending' || type === 'top_member_visit') {
            cards = [['Top Members', fmtNum(s.top_count)], ['Total Visits', fmtNum(s.total_visit)], ['Total Spent (Rp)', canRev ? fmtNum(s.grand_total) : 'Restricted']];
            $('#rep-thead').html('<tr><th>#</th><th>Member No</th><th>Name</th><th class="text-end">Visits</th><th class="text-end">Total Spent</th></tr>');
            $('#rep-tbody').html(cachedReportRows.map((r, i) => `<tr>
                <td><span class="badge bg-primary-subtle text-primary">#${i + 1}</span></td>
                <td class="fw-semibold">${esc(r.Number)}</td><td>${esc(r.Name)}</td>
                <td class="text-end">${fmtNum(r.VisitQty)}</td><td class="text-end fw-bold">${revTxt(r.TotalSpent)}</td>
            </tr>`).join('') || '<tr><td colspan="5" class="text-center text-muted py-4">No data in range.</td></tr>');
        } else if (['member_trans_point', 'member_pos_transaksi', 'member_reward_point'].includes(type)) {
            cards = [['Entries', fmtNum(s.total_rows)], ['Earned Pts', fmtNum(s.total_earn)], ['Redeemed Pts', fmtNum(s.total_redeem)], ['Unique Members', fmtNum(s.unique_members)]];
            $('#rep-thead').html('<tr><th>Member No</th><th>Name</th><th>Outlet</th><th>Sales No</th><th>Date</th><th class="text-end">Total</th><th class="text-end">Point Get</th><th class="text-end">Before</th><th class="text-end">Current</th><th>Type</th></tr>');
            $('#rep-tbody').html(cachedReportRows.map(r => `<tr>
                <td class="fw-semibold">${esc(r.Number)}</td><td>${esc(r.Name)}</td><td>${esc(r.OlName || r.OlNumber)}</td>
                <td>${esc(r.SalesNo)}</td><td>${esc(r.TransDate)}</td><td class="text-end">${revTxt(r.Total)}</td>
                <td class="text-end fw-bold">${fmtNum(r.PointGet)}</td><td class="text-end">${fmtNum(r.PointBefore)}</td>
                <td class="text-end">${fmtNum(r.CurrentPoints)}</td><td><span class="badge bg-light text-dark border">${esc(r.FlagLabel)}</span></td>
            </tr>`).join('') || '<tr><td colspan="10" class="text-center text-muted py-4">No data in range.</td></tr>');
        } else if (type === 'member_tambahan_point') {
            cards = [['Bonus Entries', fmtNum(s.total_rows)], ['Total Bonus Pts', fmtNum(s.total_earn)], ['Unique Members', fmtNum(s.unique_members)]];
            $('#rep-thead').html('<tr><th>Member No</th><th>Name</th><th>Date</th><th class="text-end">Bonus Points</th><th class="text-end">Before</th><th class="text-end">Current</th><th>User</th></tr>');
            $('#rep-tbody').html(cachedReportRows.map(r => `<tr>
                <td class="fw-semibold">${esc(r.Number)}</td><td>${esc(r.Name)}</td><td>${esc(r.TransDate)}</td>
                <td class="text-end fw-bold text-success">${fmtNum(r.PointGet)}</td><td class="text-end">${fmtNum(r.PointBefore)}</td>
                <td class="text-end">${fmtNum(r.CurrentPoints)}</td><td>${esc(r.Usr || '-')}</td>
            </tr>`).join('') || '<tr><td colspan="7" class="text-center text-muted py-4">No data in range.</td></tr>');
        } else if (type === 'member_point_edit') {
            cards = [['Adjustments', fmtNum(s.total_rows)], ['Net Adjusted Pts', fmtNum(s.total_adjusted)], ['Unique Members', fmtNum(s.unique_members)]];
            $('#rep-thead').html('<tr><th>Admin User</th><th>BusiDate</th><th>Member No</th><th>Name</th><th class="text-end">Point Adjusted</th><th class="text-end">Point Before</th><th>Notes</th></tr>');
            $('#rep-tbody').html(cachedReportRows.map(r => `<tr>
                <td>${esc(r.Usr)}</td><td>${esc(r.Busidate)}</td><td class="fw-semibold">${esc(r.Number)}</td>
                <td>${esc(r.Name)}</td><td class="text-end fw-bold">${fmtNum(r.PointGet)}</td>
                <td class="text-end">${fmtNum(r.PointBefore)}</td><td>${esc(r.Notes || '-')}</td>
            </tr>`).join('') || '<tr><td colspan="7" class="text-center text-muted py-4">No data in range.</td></tr>');
        }

        $('#rep-summary-cards').html(cards.map(([lbl, val]) => `
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm"><div class="card-body py-3">
                    <div class="text-xs text-muted text-uppercase fw-semibold">${lbl}</div>
                    <div class="h5 fw-bold mb-0 mt-1">${val}</div>
                </div></div>
            </div>`).join(''));
    }).fail(xhr => showAlert(xhr.responseJSON?.message || 'Failed to load report.', 'danger'));
}

function exportReportCsv() {
    if (!cachedReportRows.length) return showAlert('Run a report first before exporting.', 'warning');
    const keys = Object.keys(cachedReportRows[0]);
    const lines = [keys.join(',')].concat(cachedReportRows.map(row => keys.map(k => `"${String(row[k] ?? '').replace(/"/g, '""')}"`).join(',')));
    const blob = new Blob([lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `branch-report-${$('#rep-type').val()}.csv`;
    a.click();
    URL.revokeObjectURL(url);
}

// ==================== 6. BRANCH USERS (management_all) ====================
function syncUserRoleFields() {
    const role = $('#u-role').val();
    $('#u-single-outlet-wrap').toggleClass('d-none', role !== 'outlet_manager');
    $('#u-multi-outlet-wrap').toggleClass('d-none', role !== 'management_limited');
    $('#u-memberno-wrap').toggleClass('d-none', role !== 'member');
}
$('#u-role').on('change', syncUserRoleFields);

function loadUsers() {
    if (!IS_MGMT_ALL) return;
    $.get('/portal-api/users').done(res => {
        cachedUsers = res.users || [];
        cachedAllOutlets = res.outlets || [];

        const outletMap = {};
        cachedAllOutlets.forEach(o => { outletMap[o.ID] = o.Nama; });

        $('#u-default-outlet').html(cachedAllOutlets.map(o => `<option value="${o.ID}">${esc(o.Nama)} (${esc(o.Kode)})</option>`).join(''));
        $('#u-outlets-checkboxes').html(cachedAllOutlets.map(o => `
            <div class="form-check">
                <input class="form-check-input u-outlet-cb" type="checkbox" value="${o.ID}" id="uo-${o.ID}">
                <label class="form-check-label small" for="uo-${o.ID}">${esc(o.Nama)} (${esc(o.Kode)})</label>
            </div>`).join(''));

        $('#users-tbody').html(cachedUsers.map(u => {
            const outletsTxt = u.role_type === 'management_all'
                ? '<span class="text-primary fw-semibold">All Outlets</span>'
                : (u.outlet_ids || []).map(id => `<span class="badge bg-light text-dark border me-1">${esc(outletMap[id] || '#' + id)}</span>`).join('') || '-';
            const statusBadge = u.is_active
                ? '<span class="badge bg-success-subtle text-success">Active</span>'
                : `<span class="badge bg-danger-subtle text-danger">Inactive (Soft Deleted)</span>`;
            const actionBtn = u.is_active
                ? `<button class="btn btn-sm btn-outline-danger" onclick="softDeleteUser(${u.id}, '${esc(u.username)}')" title="Deactivate (Soft Delete)"><i class="fa-solid fa-user-slash"></i></button>`
                : `<button class="btn btn-sm btn-outline-success" onclick="restoreUser(${u.id}, '${esc(u.username)}')" title="Restore User"><i class="fa-solid fa-rotate-left"></i></button>`;
            const rptBadge = Number(u.rptf) > 0
                ? `<span class="badge bg-primary-subtle text-primary ms-1">rptf:${u.rptf}</span>`
                : `<span class="badge bg-warning-subtle text-dark ms-1">No Report</span>`;
            return `<tr class="${u.is_active ? '' : 'table-secondary opacity-75'}" style="cursor:pointer;" onclick="openUserModal(${u.id})" title="Click row to view / edit user">
                <td class="fw-semibold">${esc(u.username)}</td>
                <td>${esc(u.full_name)}</td>
                <td>${esc(u.email)}</td>
                <td><span class="badge bg-info-subtle text-dark">${esc(u.role_label)}</span>${rptBadge}</td>
                <td>${outletsTxt}</td>
                <td>${statusBadge}</td>
                <td class="text-end text-nowrap" onclick="event.stopPropagation()">
                    <button class="btn btn-sm btn-outline-primary" onclick="openUserModal(${u.id})" title="Edit"><i class="fa-solid fa-pen"></i></button>
                    ${actionBtn}
                </td>
            </tr>`;
        }).join(''));
    });
}

function openUserModal(userId = null) {
    const u = userId ? cachedUsers.find(x => x.id === userId) : null;
    $('#userModalTitle').text(u ? `Edit User: ${u.username}` : 'Add Branch User');
    $('#u-id').val(u ? u.id : '');
    $('#u-username').val(u ? u.username : '').prop('readonly', !!u);
    $('#u-fullname').val(u ? u.full_name : '');
    $('#u-email').val(u ? u.email : '');
    $('#u-password').val('').prop('required', !u);
    $('#u-pass-hint').text(u ? '(leave blank to keep current)' : '*');
    $('#u-role').val(u ? u.role_type : 'outlet_manager');
    $('#u-rptf').val(u ? String(u.rptf ?? 1) : '1');
    $('#u-rptpriv').val(u ? String(u.rpt_priv ?? 1) : '1');
    $('#u-memberno').val(u ? (u.member_no || '') : '');
    $('.u-outlet-cb').prop('checked', false);
    if (u && u.outlet_ids) {
        u.outlet_ids.forEach(id => $(`#uo-${id}`).prop('checked', true));
        if (u.default_outlet_id) $('#u-default-outlet').val(u.default_outlet_id);
        else if (u.outlet_ids[0]) $('#u-default-outlet').val(u.outlet_ids[0]);
    }
    syncUserRoleFields();
    new bootstrap.Modal(document.getElementById('userModal')).show();
}

$('#user-form').on('submit', function (e) {
    e.preventDefault();
    const id = $('#u-id').val();
    const role = $('#u-role').val();
    const outletIds = role === 'outlet_manager'
        ? [Number($('#u-default-outlet').val())]
        : $('.u-outlet-cb:checked').map((_, el) => Number(el.value)).get();

    const payload = {
        username: $('#u-username').val(),
        full_name: $('#u-fullname').val(),
        email: $('#u-email').val(),
        password: $('#u-password').val() || undefined,
        role_type: role,
        outlet_ids: outletIds,
        default_outlet_id: role === 'outlet_manager' ? Number($('#u-default-outlet').val()) : null,
        member_no: $('#u-memberno').val() || null,
        rptf: Number($('#u-rptf').val()),
        rpt_priv: Number($('#u-rptpriv').val()),
        is_active: 1
    };

    $.ajax({
        url: id ? `/portal-api/users/${id}` : '/portal-api/users',
        method: id ? 'PUT' : 'POST',
        data: payload
    }).done(res => {
        bootstrap.Modal.getInstance(document.getElementById('userModal')).hide();
        showAlert(res.message);
        loadUsers();
    }).fail(xhr => showAlert(xhr.responseJSON?.message || xhr.responseJSON?.error || 'Failed to save user.', 'danger'));
});

function softDeleteUser(id, username) {
    if (!confirm(`Deactivate user "${username}"? (Soft delete: user will be marked inactive and can be restored later.)`)) return;
    $.ajax({ url: `/portal-api/users/${id}`, method: 'DELETE' })
        .done(res => { showAlert(res.message); loadUsers(); })
        .fail(xhr => showAlert(xhr.responseJSON?.error || 'Failed to deactivate user.', 'danger'));
}

function restoreUser(id, username) {
    $.post(`/portal-api/users/${id}/restore`)
        .done(res => { showAlert(res.message); loadUsers(); })
        .fail(xhr => showAlert(xhr.responseJSON?.error || 'Failed to restore user.', 'danger'));
}

$('#branding-form').on('submit', function (e) {
    e.preventDefault();
    const fd = new FormData(this);
    $.ajax({
        url: '/portal-api/branding',
        method: 'POST',
        data: fd,
        processData: false,
        contentType: false
    }).done(res => {
        bootstrap.Modal.getInstance(document.getElementById('brandingModal')).hide();
        showAlert(res.message);
        $('#sidebar-brand-title').text(res.branding.brand_title);
        if (res.branding.logo_url) {
            $('#sidebar-logo-box').html(`<img src="${res.branding.logo_url}" alt="Logo" class="w-100 h-100 object-fit-cover bg-white">`);
        }
    }).fail(xhr => showAlert(xhr.responseJSON?.message || 'Failed to update branding.', 'danger'));
});

function resetBranding() {
    if (!confirm('Reset branch logo & title to default?')) return;
    $.ajax({ url: '/portal-api/branding', method: 'DELETE' })
        .done(res => {
            bootstrap.Modal.getInstance(document.getElementById('brandingModal')).hide();
            showAlert(res.message);
            $('#sidebar-brand-title').text(res.branding.brand_title);
            $('#sidebar-logo-box').html('<i class="fa-solid fa-store text-white"></i>');
        });
}

// ==================== MEMBER PORTAL HOME ====================
function loadMemberHome() {
    $.get('/portal-api/members').done(res => {
        const m = (res.members || [])[0];
        if (!m) {
            $('#member-profile-cards').html('<div class="col-12"><div class="alert alert-warning">No linked member record found for this account.</div></div>');
            return;
        }
        $('#member-profile-cards').html(`
            <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body">
                <div class="text-xs text-muted text-uppercase">Member Name &amp; No</div>
                <div class="h5 fw-bold mt-1">${esc(m.Name)}</div>
                <div class="small text-muted">${esc(m.Number)} &bull; ${esc(m.TierName || 'Member')}</div>
            </div></div></div>
            <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body">
                <div class="text-xs text-muted text-uppercase">Available Points</div>
                <div class="h3 fw-bold text-primary mt-1">${fmtNum(m.Points)} pts</div>
            </div></div></div>
            <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body">
                <div class="text-xs text-muted text-uppercase">Home Outlet</div>
                <div class="h5 fw-bold mt-1">${esc(m.OutletName || '-')}</div>
            </div></div></div>`);

        $.get(`/portal-api/members/${encodeURIComponent(m.Number)}/history`).done(h => {
            $('#member-own-sales').html((h.sales || []).map(s => `<tr>
                <td>${esc(s.Number)}</td><td>${esc(s.TransDate)}</td><td>${esc(s.olName)}</td>
                <td class="text-end">${fmtNum(s.Total)}</td><td class="text-end">${fmtNum(s.getPoint)}</td>
            </tr>`).join('') || '<tr><td colspan="5" class="text-center text-muted">No transactions yet.</td></tr>');

            $('#member-own-points').html((h.points || []).map(p => `<tr>
                <td>${esc(p.TransDate)}</td><td>${esc(p.TrxType)}</td><td>${esc(p.OlName)}</td><td class="text-end fw-bold">${fmtNum(p.PointGet)}</td>
            </tr>`).join('') || '<tr><td colspan="4" class="text-center text-muted">No point records yet.</td></tr>');
        });
    });
}

// ==================== 8. MEMBER TIERS (Management CRUD, Outlet Manager View-Only) ====================
function loadMemberTiers() {
    $.get('/portal-api/member-tiers').done(res => {
        cachedTiers = res.tiers || [];
        const rows = cachedTiers.map(t => {
            const badge = Number(t.IsActive) === 1
                ? '<span class="badge bg-success-subtle text-success">Active</span>'
                : '<span class="badge bg-secondary-subtle text-secondary">Inactive</span>';
            const actions = res.can_edit
                ? `<td class="text-end text-nowrap" onclick="event.stopPropagation()">
                    <button class="btn btn-sm btn-outline-primary" onclick="openTierModal(${t.ID})" title="Edit"><i class="fa-solid fa-pen"></i></button>
                    <button class="btn btn-sm btn-outline-danger" onclick="deleteTier(${t.ID}, '${esc(t.Name)}')" title="Delete"><i class="fa-solid fa-trash"></i></button>
                   </td>`
                : '';
            return `<tr style="cursor:pointer;" onclick="openTierModal(${t.ID})" title="Click row to view / edit tier">
                <td>#${t.ID}</td>
                <td class="fw-semibold">${esc(t.Name)}</td>
                <td>Level ${t.TierLevel}</td>
                <td><span class="badge bg-info-subtle text-dark">${t.EarnMultiplier}x</span></td>
                <td class="text-end">Rp ${fmtNum(t.PointValue)}</td>
                <td class="text-end">Rp ${fmtNum(t.RPointValue)}</td>
                <td class="text-end">Rp ${fmtNum(t.MinTrans)}</td>
                <td>${badge}</td>
                ${actions}
            </tr>`;
        }).join('');
        $('#tiers-tbody').html(rows || '<tr><td colspan="9" class="text-center text-muted py-4">No member tiers found.</td></tr>');
    }).fail(xhr => showAlert(xhr.responseJSON?.message || 'Failed to load member tiers.', 'danger'));
}

function openTierModal(id = null) {
    const t = id ? cachedTiers.find(x => Number(x.ID) === Number(id)) : null;
    $('#tierModalTitle').text(t ? `Member Tier #${t.ID}: ${t.Name}` : 'Add Member Tier');
    $('#tm-id').val(t ? t.ID : '');
    $('#tm-name').val(t ? t.Name : '');
    $('#tm-level').val(t ? t.TierLevel : 1);
    $('#tm-mult').val(t ? t.EarnMultiplier : '1.00');
    $('#tm-pval').val(t ? t.PointValue : '10000');
    $('#tm-rval').val(t ? (t.RPointValue ?? '') : '1');
    $('#tm-mintrans').val(t ? (t.MinTrans ?? 0) : 0);
    $('#tm-upspend').val(t ? (t.UpgradeMinSpend ?? '') : '');
    $('#tm-uppoint').val(t ? (t.UpgradeMinPoint ?? '') : '');
    $('#tm-fee').val(t ? (t.MembershipFee ?? 0) : 0);
    $('#tm-valid').val(t ? (t.ValidMonths ?? '') : '');
    $('#tm-active').prop('checked', t ? Number(t.IsActive) === 1 : true);
    $('#tier-form input').prop('disabled', !IS_MANAGEMENT);
    new bootstrap.Modal(document.getElementById('tierModal')).show();
}

$('#tier-form').on('submit', function (e) {
    e.preventDefault();
    const id = $('#tm-id').val();
    const payload = {
        name: $('#tm-name').val(),
        tier_level: $('#tm-level').val(),
        earn_multiplier: $('#tm-mult').val(),
        point_value: $('#tm-pval').val(),
        r_point_value: $('#tm-rval').val() || null,
        min_trans: $('#tm-mintrans').val() || 0,
        upgrade_min_spend: $('#tm-upspend').val() || null,
        upgrade_min_point: $('#tm-uppoint').val() || null,
        membership_fee: $('#tm-fee').val() || 0,
        valid_months: $('#tm-valid').val() || null,
        is_active: $('#tm-active').is(':checked') ? 1 : 0
    };
    $.ajax({
        url: id ? `/portal-api/member-tiers/${id}` : '/portal-api/member-tiers',
        method: id ? 'PUT' : 'POST',
        data: payload
    }).done(res => {
        bootstrap.Modal.getInstance(document.getElementById('tierModal')).hide();
        showAlert(res.message);
        loadMemberTiers();
    }).fail(xhr => showAlert(xhr.responseJSON?.message || xhr.responseJSON?.error || 'Failed to save tier.', 'danger'));
});

function deleteTier(id, name) {
    if (!confirm(`Delete Member Tier "${name}"?`)) return;
    $.ajax({ url: `/portal-api/member-tiers/${id}`, method: 'DELETE' })
        .done(res => { showAlert(res.message); loadMemberTiers(); })
        .fail(xhr => showAlert(xhr.responseJSON?.error || 'Failed to delete tier.', 'danger'));
}

// ==================== 0. MEMBERSHIP EXECUTIVE DASHBOARD ====================
let cachedExecBirthdays = [];
let cachedExecActive = [];
let cachedExecCanRev = true;

function getInitials(name) {
    const parts = String(name || '?').trim().split(/\s+/).filter(Boolean);
    if (parts.length >= 2) return (parts[0][0] + parts[1][0]).toUpperCase();
    return String(parts[0] || '?').substring(0, 2).toUpperCase();
}

function renderBirthdayBadge(off) {
    if (off === -1) return '<span class="badge bg-secondary-subtle text-secondary">Yesterday</span>';
    if (off === 0) return '<span class="badge bg-danger-subtle text-danger"><i class="fa-solid fa-cake-candles me-1"></i>Today</span>';
    if (off === 1) return '<span class="badge bg-warning-subtle text-dark">Tomorrow (D+1)</span>';
    return `<span class="badge bg-primary-subtle text-primary">D+${off}</span>`;
}

function renderPromoTierBadge(tier) {
    if (tier === 'VIP') return '<span class="badge bg-success-subtle text-success"><i class="fa-solid fa-crown me-1"></i>VIP</span>';
    if (tier === 'Potential') return '<span class="badge bg-primary-subtle text-primary">Potential</span>';
    return '<span class="badge bg-secondary-subtle text-secondary">Regular</span>';
}

function renderRankPill(rank) {
    const cls = rank <= 3 ? `rank-${rank}` : 'rank-other';
    return `<span class="rank-pill ${cls}">${rank}</span>`;
}

function focusDashSection(panelId) {
    const el = document.getElementById(panelId);
    if (!el) return;
    el.scrollIntoView({ behavior: 'smooth', block: 'start' });
    el.classList.add('section-highlight');
    setTimeout(() => el.classList.remove('section-highlight'), 1400);
}

function setExecQuickRange(days) {
    const to = new Date();
    const from = new Date();
    from.setDate(to.getDate() - (days - 1));
    $('#exec-from').val(from.toISOString().slice(0, 10));
    $('#exec-to').val(to.toISOString().slice(0, 10));
    loadExecutiveDashboard();
}

function loadExecutiveDashboard() {
    $.get('/portal-api/executive-dashboard', {
        outlet_id: $('#exec-outlet').val(),
        date_from: $('#exec-from').val(),
        date_to: $('#exec-to').val(),
        top_limit: $('#exec-limit').val()
    }).done(res => {
        cachedExecCanRev = res.can_view_revenue !== false;
        cachedExecBirthdays = res.birthdays || [];
        cachedExecActive = res.active_members || [];
        const k = res.kpi || {};

        $('#exec-today-lbl').text(res.today_label || '');
        $('#kpi-bday-count').text(fmtNum(k.bday_window_count));
        $('#kpi-bday-sub').text(`${fmtNum(k.bday_today_count)} birthdays today`);
        $('#kpi-top-spend-val').text(cachedExecCanRev ? ('Rp ' + fmtNum(k.top_spend_val)) : 'Restricted');
        $('#kpi-top-spend-name').text(k.top_spend_name || '-');
        $('#kpi-top-qty-val').text(`${fmtNum(k.top_qty_val)}x`);
        $('#kpi-top-qty-name').text(k.top_qty_name || '-');
        $('#kpi-active-count').text(fmtNum(k.active_count));
        $('#kpi-active-rev').text(cachedExecCanRev ? ('Revenue: Rp ' + fmtNum(k.active_revenue)) : 'Revenue: Restricted');

        renderBirthdaysTable();
        renderActiveMembersTable();

        const renderRankRows = (list, primaryKey) => (list || []).map((r, i) => `
            <tr style="cursor:pointer;" onclick="openExecHistory('${esc(r.Number)}')">
                <td>${renderRankPill(i + 1)}</td>
                <td><div class="fw-semibold">${esc(r.Name)}</div><div class="text-xs text-muted">${esc(r.Number)}</div></td>
                <td class="text-end fw-semibold">${fmtNum(r.TransCount)}x</td>
                <td class="text-end fw-bold text-success">${cachedExecCanRev ? ('Rp ' + fmtNum(r.TotalSpend)) : 'Restricted'}</td>
                <td class="text-end" onclick="event.stopPropagation()">
                    <button class="btn btn-sm btn-outline-secondary" onclick="openExecHistory('${esc(r.Number)}')"><i class="fa-solid fa-clock-rotate-left"></i> History</button>
                </td>
            </tr>`).join('') || '<tr><td colspan="5" class="text-center text-muted py-3">No transactions in selected period.</td></tr>';

        $('#exec-top-spend-tbody').html(renderRankRows(res.top_spend));
        $('#exec-top-qty-tbody').html(renderRankRows(res.top_qty));
    }).fail(xhr => showAlert(xhr.responseJSON?.message || 'Failed to load Executive Dashboard.', 'danger'));
}

function renderBirthdaysTable() {
    const q = ($('#bday-search').val() || '').toLowerCase().trim();
    const lim = Number($('#bday-show-limit').val() || 10);
    const filtered = cachedExecBirthdays.filter(r => !q || String(r.name).toLowerCase().includes(q) || String(r.number).toLowerCase().includes(q) || String(r.mobile_no).toLowerCase().includes(q));
    const slice = filtered.slice(0, lim);

    $('#exec-bday-tbody').html(slice.map(r => `
        <tr style="cursor:pointer;" onclick="openExecHistory('${esc(r.number)}')">
            <td>
                <div class="d-flex align-items-center gap-2">
                    <span class="avatar-init">${esc(getInitials(r.name))}</span>
                    <div><div class="fw-semibold">${esc(r.name)}</div><div class="text-xs text-muted">${esc(r.number)}</div></div>
                </div>
            </td>
            <td>${esc(r.mobile_no || '-')}</td>
            <td>${esc(r.dob_text)}</td>
            <td>${renderBirthdayBadge(r.day_offset)}</td>
            <td class="text-end fw-semibold">${fmtNum(r.trans_count)}x</td>
            <td class="text-end fw-bold text-success">${cachedExecCanRev ? ('Rp ' + fmtNum(r.total_spend)) : 'Restricted'}</td>
            <td>${renderPromoTierBadge(r.promo_tier)}</td>
            <td class="text-end" onclick="event.stopPropagation()">
                <button class="btn btn-sm btn-outline-secondary" onclick="openExecHistory('${esc(r.number)}')"><i class="fa-solid fa-clock-rotate-left me-1"></i>History</button>
            </td>
        </tr>`).join('') || '<tr><td colspan="8" class="text-center text-muted py-4">No birthday members found.</td></tr>');
}

function renderActiveMembersTable() {
    const q = ($('#active-search').val() || '').toLowerCase().trim();
    const lim = Number($('#active-show-limit').val() || 10);
    const filtered = cachedExecActive.filter(r => !q || String(r.Name).toLowerCase().includes(q) || String(r.Number).toLowerCase().includes(q) || String(r.MobileNo).toLowerCase().includes(q));
    const slice = filtered.slice(0, lim);

    $('#exec-active-tbody').html(slice.map(r => `
        <tr style="cursor:pointer;" onclick="openExecHistory('${esc(r.Number)}')">
            <td><div class="fw-semibold">${esc(r.Name)}</div><div class="text-xs text-muted">${esc(r.Number)}</div></td>
            <td><div>${esc(r.MobileNo || '-')}</div><div class="text-xs text-muted">${esc(r.Email || '')}</div></td>
            <td class="text-end fw-semibold">${fmtNum(r.TransCount)}x</td>
            <td class="text-end fw-bold text-success">${cachedExecCanRev ? ('Rp ' + fmtNum(r.TotalSpend)) : 'Restricted'}</td>
            <td>${esc(r.LastTransDate || '-')}</td>
            <td class="text-end text-nowrap" onclick="event.stopPropagation()">
                <button class="btn btn-sm btn-outline-secondary" onclick="openExecHistory('${esc(r.Number)}')"><i class="fa-solid fa-clock-rotate-left"></i> History</button>
                <button class="btn btn-sm btn-outline-primary" onclick="openPromoEmailModal('${esc(r.Email || '')}', '${esc(r.Name)}')" title="Send Promo Email"><i class="fa-solid fa-envelope"></i></button>
            </td>
        </tr>`).join('') || '<tr><td colspan="6" class="text-center text-muted py-4">No active members in selected period.</td></tr>');
}

function openExecHistory(memberNo) {
    $('#eh-title').text(memberNo);
    $('#eh-summary-cards').html('');
    $('#eh-fav-list').html('<li class="list-group-item text-muted small">Loading...</li>');
    $('#eh-tx-tbody').html('<tr><td colspan="5" class="text-center small">Loading...</td></tr>');
    new bootstrap.Modal(document.getElementById('execHistoryModal')).show();

    $.get(`/portal-api/executive-dashboard/member-history/${encodeURIComponent(memberNo)}`).done(res => {
        $('#eh-title').text(`${res.member_name} (${res.member_no})`);
        const canRev = res.can_view_revenue !== false;
        $('#eh-summary-cards').html([
            ['Points Balance', fmtNum(res.points) + ' pts'],
            ['Total Visits', fmtNum(res.total_trans) + 'x'],
            ['Lifetime Spend', canRev ? ('Rp ' + fmtNum(res.total_spend)) : 'Restricted'],
            ['Avg Spend', canRev ? ('Rp ' + fmtNum(res.avg_spend)) : 'Restricted'],
        ].map(([l, v]) => `<div class="col-6 col-md-3"><div class="border rounded-3 p-2 bg-light"><div class="text-xs text-muted">${l}</div><div class="fw-bold">${v}</div></div></div>`).join(''));

        $('#eh-fav-list').html((res.favorite_items || []).map(f => `<li class="list-group-item d-flex justify-content-between small"><span>${esc(f.ItemName)}</span><span class="badge bg-primary-subtle text-primary">${fmtNum(f.TotalQty)}x</span></li>`).join('') || '<li class="list-group-item text-muted small">No favorite items yet.</li>');

        $('#eh-tx-tbody').html((res.transactions || []).map(t => `<tr>
            <td>${esc(t.SalesNo)}</td><td>${esc(t.TransDate)}</td><td>${esc(t.OutletName)}</td><td>${esc(t.PayNm)}</td>
            <td class="text-end fw-semibold">${canRev ? ('Rp ' + fmtNum(t.Total)) : 'Restricted'}</td>
        </tr>`).join('') || '<tr><td colspan="5" class="text-center text-muted">No transactions found.</td></tr>');
    }).fail(xhr => showAlert(xhr.responseJSON?.error || 'Failed to load member history.', 'danger'));
}

function openPromoEmailModal(email, name) {
    $('#pe-to').val(email);
    $('#pe-subject').val(`Special Member Promo for ${name}`);
    $('#pe-body').val(`Dear ${name},\n\nThank you for being our valued member! Enjoy special privileges on your next visit.`);
    $('#pe-file').val('');
    new bootstrap.Modal(document.getElementById('promoEmailModal')).show();
}

$('#promo-email-form').on('submit', function (e) {
    e.preventDefault();
    const fd = new FormData(this);
    $.ajax({ url: '/portal-api/executive-dashboard/send-promo-email', method: 'POST', data: fd, processData: false, contentType: false })
        .done(res => { bootstrap.Modal.getInstance(document.getElementById('promoEmailModal')).hide(); showAlert(res.message); })
        .fail(xhr => showAlert(xhr.responseJSON?.error || xhr.responseJSON?.message || 'Failed to send email.', 'danger'));
});

$(function () {
    if (IS_MEMBER_ROLE) {
        loadMemberHome();
    } else {
        loadExecutiveDashboard();
    }
});
</script>
@endpush
