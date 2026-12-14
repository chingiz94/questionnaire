<svg class="ribbon" aria-hidden="true" viewBox="0 0 800 500" preserveAspectRatio="none">
<defs>
<linearGradient id="metal" x1="0" x2="1" y1="0" y2=".3">
<stop stop-color="#00e6cd"/><stop offset=".24" stop-color="#007068"/><stop offset=".46" stop-color="#e0f8f6"/><stop offset=".58" stop-color="#7a8789"/><stop offset=".76" stop-color="#144347"/><stop offset="1" stop-color="#00ffde"/>
</linearGradient>
<linearGradient id="aqua"><stop stop-color="#005855"/><stop offset=".52" stop-color="#00ffdc"/><stop offset="1" stop-color="#009d95"/></linearGradient>
</defs>
<g fill="none" stroke="url(#metal)">
@for($i=0;$i<=85;$i++)
<path opacity="{{ .27+abs(cos($i/14))*.56 }}" stroke-width="{{ $i%10===0?1.6:.85 }}" d="M-20 {{ 215+$i*3.5 }} C270 {{ 705-$i*5 }} 458 {{ -175+$i*6 }} 830 {{ 50+$i*1.4 }}"/>
@endfor
</g>
<g fill="none" stroke="url(#aqua)">
@for($i=0;$i<=42;$i++)
<path opacity="{{ 1-$i/55 }}" stroke-width="{{ $i===0?4:1 }}" d="M-10 {{ 320+$i*2 }} C320 {{ 590-$i*4 }} 550 {{ 40+$i*9 }} 820 {{ 10+$i*4 }}"/>
@endfor
</g></svg>
