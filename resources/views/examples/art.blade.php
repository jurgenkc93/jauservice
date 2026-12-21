<svg aria-hidden="true" viewBox="0 0 440 390" fill="none">
    <circle cx="220" cy="195" r="188" fill="var(--accent)" opacity=".1"/>
    <circle cx="220" cy="195" r="162" stroke="currentColor" opacity=".45" stroke-dasharray="2 7"/>
    @switch($site->illustration)
        @case('electric')
            <g stroke="currentColor" stroke-width="9" stroke-linecap="round" stroke-linejoin="round">
                <path d="M46 192 220 54l174 138M94 190v122h67m118 0h67V190"/>
                <path d="M56 124 30 109m354 15 26-15M220 15v15"/>
            </g>
            <path fill="var(--accent)" d="m244 99-108 135h73l-26 115 125-160h-82z"/>
            @break
        @case('ledger')
            <rect x="76" y="68" width="288" height="254" rx="19" fill="var(--accent)" transform="rotate(-10 220 195)"/>
            <rect x="82" y="76" width="276" height="238" rx="16" fill="#fffaf0"/>
            <path d="M110 115h98m-98 21h59m-59 144h218" stroke="#234a42" stroke-width="7" stroke-linecap="round"/>
            <path d="M128 258v-43m45 43v-66m45 66v-49m45 49v-84m45 84v-112" stroke="var(--base)" stroke-width="29"/>
            <circle cx="337" cy="99" r="50" fill="var(--accent)"/>
            <path d="m313 99 16 16 31-34" stroke="var(--on-accent)" stroke-width="8" stroke-linejoin="round"/>
            @break
        @case('language')
            <g transform="rotate(-9 200 140)">
                <path fill="var(--accent)" d="M99 49h145a72 72 0 0 1 0 144H142l-57 44 3-44A72 72 0 0 1 99 49"/>
                <text x="171" y="141" text-anchor="middle" fill="var(--on-accent)" font-size="62" font-weight="850">Hello!</text>
            </g>
            <g transform="rotate(8 260 260)">
                <path fill="#fff6eb" d="M192 181h142a72 72 0 0 1 6 144l5 43-58-43h-95a72 72 0 0 1 0-144"/>
                <text x="262" y="268" text-anchor="middle" fill="#352466" font-size="47" font-weight="800">Bonjour !</text>
            </g>
            @break
        @default
            @for($i = 0; $i < 8; $i++)
                <path d="M220 52a143 143 0 0 1 99 40l-99 52-43 17z" fill="var(--accent)" transform="rotate({{ $i * 45 }} 220 195)"/>
            @endfor
    @endswitch
</svg>
