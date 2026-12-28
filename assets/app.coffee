# Front end for the job tracker. Compiled to public/js/app.js with `npm run build`.

api = (method, url, body) ->
  response = await fetch url,
    method: method
    headers: { 'Content-Type': 'application/json' }
    body: if body? then JSON.stringify(body) else undefined
  data = if response.status is 204 then null else await response.json()
  throw new Error(data?.error ? 'Request failed') unless response.ok
  data

escape = (text) ->
  div = document.createElement 'div'
  div.textContent = text ? ''
  div.innerHTML

statusSelect = (job) ->
  options = ("<option#{if s is job.status then ' selected' else ''}>#{s}</option>" for s in window.JOB_STATUSES)
  "<select data-action=\"status\">#{options.join ''}</select>"

render = (jobs) ->
  document.getElementById('jobs').innerHTML = (for job in jobs
    """<tr data-id="#{job.id}">
         <td>#{escape job.company}</td><td>#{escape job.title}</td><td>#{escape job.location}</td>
         <td>#{statusSelect job}</td><td><button data-action="delete">Delete</button></td>
       </tr>"""
  ).join ''

showError = (error) ->
  document.getElementById('message').textContent = error?.message ? ''

updateCounts = (counts) ->
  for status, count of counts
    document.querySelector("[data-count=\"#{status}\"]")?.textContent = count

refresh = ->
  status = document.getElementById('filter').value
  [jobs, counts] = await Promise.all [
    api 'GET', "/api/jobs#{if status then "?status=#{status}" else ''}"
    api 'GET', '/api/jobs/counts'
  ]
  render jobs
  updateCounts counts

document.getElementById('new-job').addEventListener 'submit', (event) ->
  event.preventDefault()
  form = event.target
  try
    await api 'POST', '/api/jobs', Object.fromEntries(new FormData(form))
    form.reset()
    showError null
    await refresh()
  catch error
    showError error

document.getElementById('filter').addEventListener 'change', -> refresh().catch(showError)

document.getElementById('jobs').addEventListener 'change', (event) ->
  return unless event.target.dataset.action is 'status'
  id = event.target.closest('tr').dataset.id
  api('PATCH', "/api/jobs/#{id}", status: event.target.value).then(refresh).catch(showError)

document.getElementById('jobs').addEventListener 'click', (event) ->
  return unless event.target.dataset.action is 'delete'
  id = event.target.closest('tr').dataset.id
  api('DELETE', "/api/jobs/#{id}").then(refresh).catch(showError)

refresh().catch(showError)
