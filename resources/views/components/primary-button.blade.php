<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center rounded-md bg-[#388E24] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#2E8B22] focus:outline-none focus:ring-2 focus:ring-[#388E24] focus:ring-offset-2']) }}>
    {{ $slot }}
</button>
