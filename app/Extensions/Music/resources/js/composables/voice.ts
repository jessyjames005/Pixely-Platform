/** Autocorrelation: returns a MIDI note for a clearly pitched voice, else 0. */
export function detectNote(samples: Float32Array, rate: number): { note: number; level: number } {
  let energy = 0
  for (const v of samples) energy += v * v
  const level = Math.min(100, Math.sqrt(energy / samples.length) * 600)
  if (level < 8) return { note: 0, level }
  const size = 1024
  let bestLag = 0
  let best = 0
  // Singing range: about 80 to 1000 Hz.
  for (let lag = Math.floor(rate / 1000); lag <= Math.floor(rate / 80); lag++) {
    let dot = 0
    let a = 0
    let b = 0
    for (let i = 0; i < size; i++) {
      const x = samples[i]!
      const y = samples[i + lag]!
      dot += x * y
      a += x * x
      b += y * y
    }
    const score = dot / (Math.sqrt(a * b) || 1)
    if (score > best + 0.01) {
      best = score
      bestLag = lag
    }
  }
  return { note: best > 0.6 && bestLag ? 69 + 12 * Math.log2(rate / bestLag / 440) : 0, level }
}
