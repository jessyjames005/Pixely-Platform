import express from 'express'
import path from 'path'
import { fileURLToPath } from 'url'

const __dirname = path.dirname(fileURLToPath(import.meta.url))
const app = express()
const PORT = 6006

app.use(express.static(path.join(__dirname, '../storybook-static')))

app.listen(PORT, '127.0.0.1', () => {
  console.log(`Storybook static server running at http://127.0.0.1:${PORT}`)
})
