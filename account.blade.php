<section class="card mt-4"><div class="card-body p-4">
    <div class="d-flex align-items-center gap-3 mb-3"><h2 class="h5 mb-0">Account details</h2><span class="badge text-bg-success">Email verified</span></div>
    <dl class="row mb-0">
        <dt class="col-sm-3">Email</dt><dd class="col-sm-9 text-break">{{ auth()->user()->email }}</dd>
        <dt class="col-sm-3">Phone</dt><dd class="col-sm-9">{{ auth()->user()->phone ?? 'Not added' }}</dd>
        <dt class="col-sm-3">Account type</dt><dd class="col-sm-9">{{ ucfirst(auth()->user()->role) }}</dd>
        <dt class="col-sm-3">Joined</dt><dd class="col-sm-9 mb-0">{{ auth()->user()->created_at->format('d M Y') }}</dd>
    </dl>
</div></section>
