{{-- Animasi koki memasak. $mode: 'wait' (menunggu barista), 'prep' (diterima, bersiap), 'cook' (sedang dibuat). --}}
@php($mode = $mode ?? 'cook')
<div class="chef chef-{{ $mode }}" aria-hidden="true">
  <svg viewBox="0 0 220 200" width="200" height="182" role="img">
    {{-- uap --}}
    <g class="chef-steam" fill="none" stroke="#F2E6D3" stroke-width="4" stroke-linecap="round" opacity=".75">
      <path d="M150 70c-6-8 6-14 0-24"/><path d="M166 74c-6-8 6-14 0-24"/><path d="M182 70c-6-8 6-14 0-24"/>
    </g>
    {{-- kompor dan api --}}
    <rect x="118" y="150" width="96" height="14" rx="4" fill="#4A3A30"/>
    <g class="chef-flame"><path d="M150 150c-6-10 4-14 2-22 8 6 10 14 6 22z" fill="#E8833A"/><path d="M168 150c-6-10 4-16 2-24 8 7 10 16 6 24z" fill="#F2B544"/><path d="M186 150c-6-10 4-14 2-22 8 6 10 14 6 22z" fill="#E8833A"/></g>
    {{-- tangan + wajan --}}
    <g class="chef-pan">
      <rect x="104" y="112" width="44" height="9" rx="4.5" fill="#E9C8A6"/>
      <rect x="140" y="113" width="26" height="7" rx="3" fill="#2B2420"/>
      <path d="M160 108h52a4 4 0 0 1 4 4c0 12-12 20-30 20s-30-8-30-20a4 4 0 0 1 4-4z" fill="#3A302A" stroke="#1E1916" stroke-width="2"/>
      <g class="chef-food"><circle cx="178" cy="104" r="6" fill="#C9874A"/><circle cx="192" cy="100" r="5" fill="#7E9B58"/><circle cx="200" cy="106" r="4.5" fill="#D9A15C"/></g>
    </g>
    {{-- badan --}}
    <path d="M40 196c0-40 14-66 48-66s48 26 48 66z" fill="#F6EFE6" stroke="#D8CBBB" stroke-width="2"/>
    <path d="M88 132v64" stroke="#D8CBBB" stroke-width="2"/><circle cx="80" cy="154" r="3" fill="#B07A45"/><circle cx="80" cy="172" r="3" fill="#B07A45"/>
    <path d="M70 132l18 14 18-14" fill="#E07A5F"/>
    {{-- kepala --}}
    <g class="chef-head">
      <circle cx="88" cy="96" r="30" fill="#E9C8A6"/>
      <circle cx="78" cy="94" r="3.4" fill="#2B2420" class="chef-eye"/><circle cx="98" cy="94" r="3.4" fill="#2B2420" class="chef-eye"/>
      <path d="M78 108c6 6 14 6 20 0" fill="none" stroke="#2B2420" stroke-width="3" stroke-linecap="round"/>
      <circle cx="70" cy="104" r="4" fill="#E8A08A" opacity=".6"/><circle cx="106" cy="104" r="4" fill="#E8A08A" opacity=".6"/>
      {{-- topi koki --}}
      <g class="chef-hat"><rect x="62" y="56" width="52" height="16" rx="4" fill="#FFFFFF" stroke="#D8CBBB" stroke-width="2"/>
        <path d="M60 60c-12-4-12-24 4-24 2-14 22-18 28-6 6-10 26-8 26 8 14 0 14 20 0 22z" fill="#FFFFFF" stroke="#D8CBBB" stroke-width="2"/></g>
    </g>
    {{-- jam pasir saat menunggu --}}
    <g class="chef-clock"><circle cx="34" cy="60" r="18" fill="#F6EFE6" stroke="#B07A45" stroke-width="3"/><path class="chef-hand" d="M34 60V48" stroke="#2B2420" stroke-width="3" stroke-linecap="round"/><path d="M34 60h8" stroke="#2B2420" stroke-width="3" stroke-linecap="round"/></g>
  </svg>
</div>
