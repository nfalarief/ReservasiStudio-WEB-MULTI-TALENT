@php($style=($t->id-1)%3)
@php($tone=['#ff9ec8','#c4afff','#ffbcaa'][$style])
<svg aria-hidden="true" viewBox="0 0 400 175" class="w-full" style="background:{{$tone}}">
<defs><linearGradient id="g{{$t->id}}" x2="1" y2=".4"><stop stop-color="#fff" stop-opacity=".3"/><stop offset="1" stop-color="#110b35" stop-opacity=".32"/></linearGradient></defs>
@for($i=0;$i<17;$i++)<circle cx="200" cy="90" r="{{100+$i*9}}" fill="none" stroke="#fff" opacity=".28"/>@endfor
<g transform="rotate({{$style===1?10:-10}} 200 90)" fill="#131329">
@if($style===0)
<rect x="95" y="28" width="210" height="130" rx="12"/><rect x="100" y="32" width="200" height="118" rx="10" fill="#393252"/>
<rect x="113" y="45" width="174" height="82" rx="5" fill="#f3e8ff"/>
<path d="M113 90H287V116H113Z" fill="{{$tone}}"/>
<rect x="130" y="68" width="140" height="44" rx="22"/>
@foreach([155,245] as $x)<circle cx="{{$x}}" cy="90" r="15" fill="#fff"/><circle cx="{{$x}}" cy="90" r="10"/>@endforeach
<path d="M145 150L155 132H245L255 150Z"/>
@elseif($style===1)
@foreach([90,205] as $x)
<rect x="{{$x}}" y="11" width="106" height="157" rx="9"/>
<rect x="{{$x+5}}" y="14" width="98" height="148" rx="8" fill="#312833"/>
@foreach([[52,21],[112,41]] as [$y,$radius])
<circle cx="{{$x+54}}" cy="{{$y}}" r="{{$radius}}" stroke="#161120" stroke-width="5" fill="#54444d"/>
<circle cx="{{$x+54}}" cy="{{$y}}" r="{{$radius*.55}}" stroke="{{$tone}}" stroke-width="2"/>
@endforeach
@endforeach
@else
<rect x="60" y="28" width="280" height="130" rx="10"/><rect x="60" y="23" width="280" height="125" rx="10" fill="#333347"/>
@for($i=0;$i<18;$i++)
<rect x="{{74+$i*14}}" y="70" width="13" height="67" rx="2" fill="#fff"/>
<circle cx="{{80+$i*14}}" cy="47" r="5" fill="{{$i%3?$tone:'#19162c'}}"/>
@endfor
@for($i=0;$i<17;$i++) @if(!in_array($i%7,[2,6]))<rect x="{{83+$i*14}}" y="69" width="9" height="41" rx="2"/>@endif @endfor
@endif
</g><rect width="400" height="175" fill="url(#g{{$t->id}})"/></svg>
