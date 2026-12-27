import http from '../api/http'

export async function downloadCsv(url, params = {}, fallbackName = 'export.csv') {
  const res = await http.get(url, { params, responseType: 'blob' })
  const disposition = res.headers?.['content-disposition'] || ''
  const match = /filename="?([^";]+)"?/.exec(disposition)
  const filename = match ? match[1] : fallbackName
  const href = URL.createObjectURL(res.data)
  const link = document.createElement('a')
  link.href = href
  link.download = filename
  document.body.appendChild(link)
  link.click()
  link.remove()
  URL.revokeObjectURL(href)
}
