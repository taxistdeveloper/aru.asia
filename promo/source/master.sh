#!/bin/zsh
# music.wav -> master.wav, громкость около -14 LUFS
EQ="highpass=f=32,bass=g=-4:f=110:w=0.6,equalizer=f=2600:t=q:w=0.9:g=3,treble=g=3:f=6500"
I=$(ffmpeg -hide_banner -i music.wav -af "$EQ,ebur128" -f null - 2>&1 | grep "I:" | tail -1 | grep -oE "[-0-9.]+")
G=$(python3 -c "print(round(-13.8-($I),2))")
ffmpeg -v error -y -i music.wav -af "$EQ,volume=${G}dB,aresample=176400,alimiter=limit=0.82:attack=3:release=60:level=false,aresample=44100" master.wav
