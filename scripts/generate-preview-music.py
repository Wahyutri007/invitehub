"""Render an original, gentle instrumental for the local invitation demo.

No source recordings or melodies are sampled. Requires NumPy and FFmpeg only
when regenerating; the application serves the generated MP3 directly.
"""
from pathlib import Path
import subprocess
import wave
import numpy as np

root = Path(__file__).resolve().parents[1]
rate, beat = 44100, 60 / 84
duration = 16 * 4 * beat + 4
mix = np.zeros((int(duration * rate), 2), dtype=np.float64)


def piano(midi, start, strength=.2, length=3.5, pan=0):
    t = np.arange(int(length * rate)) / rate
    frequency = 440 * 2 ** ((midi - 69) / 12)
    tone = np.zeros_like(t)
    for harmonic, weight in enumerate([1, .42, .18, .11, .065, .028], start=1):
        decay = np.exp(-t * (1.3 + harmonic * .32))
        tone += weight * decay * np.sin(2 * np.pi * frequency * harmonic * (1 + .00012 * harmonic) * t)
    tone *= np.minimum(t / .008, 1) * np.minimum((length - t) / .15, 1) * strength
    begin = int(start * rate)
    length = min(len(tone), len(mix) - begin)
    for channel, gain in enumerate([np.sqrt((1 - pan) / 2), np.sqrt((1 + pan) / 2)]):
        mix[begin:begin+length, channel] += tone[:length] * gain


chords = [(48, 60, 64, 67, 71), (47, 59, 62, 67, 69), (45, 57, 60, 64, 67), (41, 57, 60, 64, 69),
          (43, 55, 60, 62, 67), (43, 59, 62, 65, 69), (48, 60, 64, 67, 74), (41, 57, 60, 64, 67)]
melody = [76, 74, 72, 69, 72, 71, 74, 76, 79, 76, 74, 72, 69, 71, 74, 72]
for bar in range(16):
    chord = chords[bar % len(chords)]
    start = bar * 4 * beat
    piano(chord[0], start, .24, 4.5, -.18)
    for step, note in enumerate([1, 2, 3, 4, 3, 2, 4, 3]):
        piano(chord[note], start + step * beat / 2, .12 if step % 2 else .16, 2.8, (-1) ** step * .28)
    piano(melody[bar], start + beat, .17, 3, .1)

dry = mix.copy()
for delay, gain in [(.083, .18), (.171, .12), (.293, .08), (.443, .045)]:
    offset = int(delay * rate)
    mix[offset:] += dry[:-offset, ::-1] * gain
mix *= np.minimum(np.arange(len(mix)) / (rate * .7), 1)[:, None]
mix *= np.minimum(np.arange(len(mix))[::-1] / (rate * 3), 1)[:, None]
mix *= .75 / np.max(np.abs(mix))
scratch = root / 'storage/app/indoinvite-research/preview-piano.wav'
scratch.parent.mkdir(parents=True, exist_ok=True)
with wave.open(str(scratch), 'wb') as file:
    file.setnchannels(2)
    file.setsampwidth(2)
    file.setframerate(rate)
    file.writeframes((mix * 32767).astype('<i2').tobytes())
output = root / 'public/assets/audio/preview-piano.mp3'
output.parent.mkdir(parents=True, exist_ok=True)
subprocess.run(['ffmpeg', '-hide_banner', '-loglevel', 'error', '-y', '-i', str(scratch),
                '-af', 'loudnorm=I=-20:TP=-2:LRA=7', '-ar', '44100', '-b:a', '128k', str(output)], check=True)
print(f'Original preview instrumental: {duration:.1f}s, {output.stat().st_size:,} bytes')
