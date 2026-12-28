#!/bin/zsh
# ./encode.sh папка_с_кадрами результат.mp4
ffmpeg -v error -y -framerate 30 -i "$1/%04d.jpg" -i master.wav -vf "format=gbrp,scale=out_range=tv:out_color_matrix=bt709:flags=lanczos+accurate_rnd+full_chroma_int+full_chroma_inp,format=yuv420p" -colorspace bt709 -color_primaries bt709 -color_trc bt709 -color_range tv -c:v libx264 -preset medium -crf 17 -c:a aac -b:a 256k -shortest -movflags +faststart "$2"
