<svg viewBox="0 0 160 120" fill="none" aria-hidden="true" class="pc-illustration">
<ellipse cx="80" cy="105" rx="64" ry="9" fill="#dce9ec"/><circle cx="125" cy="27" r="17" fill="#ffe7a8"/>
@if($kind==='national')
<path d="M21 84L34 68l16 6 11-18 14 4 7-14 16 4 10 18 21-5 13 21-14 9-20-4-17 8-22-7-16 7-17-5z" fill="#22968c"/><path d="M69 62V18h5v44" fill="#47637b"/><path d="M74 18h32v13H74" fill="#bf3045"/><path d="M74 31h32v13H74" fill="#fff"/><circle cx="42" cy="76" r="4" fill="#ffd97d"/><circle cx="95" cy="69" r="4" fill="#ffd97d"/>
@elseif($kind==='province')
<path d="M17 92l26-45 25 29 21-36 55 52" fill="#9bd5c7"/><rect x="48" y="53" width="65" height="44" rx="4" fill="#c8e2ee"/><path d="M42 55l38-26 40 26z" fill="#a72b45"/><rect x="56" y="63" width="10" height="14" fill="#fff"/><rect x="75" y="63" width="10" height="14" fill="#fff"/><rect x="94" y="63" width="10" height="14" fill="#fff"/><rect x="74" y="83" width="13" height="14" fill="#52788c"/><path d="M34 100h93" stroke="#52788b" stroke-width="4" stroke-linecap="round"/>
@elseif($kind==='district')
<path d="M20 91L52 33l24 38 19-28 44 48" fill="#7ac6b3"/><path d="M34 91l31-44 30 44" fill="#27958a"/><rect x="64" y="64" width="52" height="35" rx="4" fill="#fff3d9"/><path d="M58 66l32-25 33 25" fill="#a92b44"/><rect x="85" y="77" width="12" height="22" fill="#bc7759"/><path d="M23 99h114" stroke="#52788b" stroke-width="4" stroke-linecap="round"/>
@elseif($kind==='priority')
<rect x="34" y="24" width="69" height="73" rx="9" fill="#c8e8ed"/><path d="M50 44h34M50 61h24M50 78h34" stroke="#477a91" stroke-width="6" stroke-linecap="round"/><path d="M109 38l8 16 18 3-13 13 3 19-16-9-17 9 4-19-14-13 19-3z" fill="#f3b94c"/>
@else
<rect x="21" y="27" width="48" height="29" rx="6" fill="#9bd8ca"/><rect x="91" y="64" width="48" height="29" rx="6" fill="#edbd69"/><rect x="21" y="64" width="48" height="29" rx="6" fill="#bedbe9"/><path d="M69 42h45v22M45 56v8" stroke="#547289" stroke-width="5" stroke-linecap="round"/><path d="M34 41h20M34 78h20M104 78h20" stroke="#fff" stroke-width="4" stroke-linecap="round"/>
@endif
</svg>
