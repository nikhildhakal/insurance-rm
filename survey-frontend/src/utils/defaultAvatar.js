// Neutral, faceless silhouette (Facebook-style) used when a user has no profile photo.
const svg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 128 128"><rect width="128" height="128" fill="#cbd5e1"/><circle cx="64" cy="50" r="22" fill="#f8fafc"/><path d="M20 128c0-27 19-46 44-46s44 19 44 46z" fill="#f8fafc"/></svg>`
export const defaultAvatar = `data:image/svg+xml;utf8,${encodeURIComponent(svg)}`
