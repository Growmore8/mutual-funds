{{-- Santa hat on the logo during the Christmas season (1–31 Dec). Logos are wrapped in <span class="xm-hat">. --}}
<style>.xm-hat{position:relative;display:inline-block;flex-shrink:0;line-height:0}</style>
@if (now()->month === 12)
<style>.xm-hat::after{content:'';position:absolute;left:-26%;top:-44%;width:92%;height:76%;pointer-events:none;background:url('/santa-hat.svg') no-repeat center/contain;transform:rotate(-16deg);filter:drop-shadow(0 2px 2px rgba(0,0,0,.25))}</style>
@endif
