@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'rounded-md border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-950 shadow-sm outline-none placeholder:text-gray-400 focus:border-[#388E24] focus:ring-2 focus:ring-[#388E24]/20']) }}>
