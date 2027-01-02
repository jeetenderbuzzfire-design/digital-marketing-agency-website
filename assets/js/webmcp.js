// WebMCP: let in-browser agents use the site's public information.
(function () {
  var context = navigator.modelContext;
  if (!context || typeof context.registerTool !== 'function') return;
  var endpoint = document.currentScript.dataset.endpoint;

  function call(name) {
    return fetch(endpoint, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ jsonrpc: '2.0', id: 1, method: 'tools/call', params: { name: name, arguments: {} } })
    }).then(function (response) { return response.json(); })
      .then(function (reply) { return reply.result; });
  }

  [
    ['list_services', 'List the services BusinessDoctor offers, with page links.'],
    ['get_contact_details', 'Get BusinessDoctor phone, email, address and contact page.'],
    ['list_blog_posts', 'List published BusinessDoctor blog articles.']
  ].forEach(function (tool) {
    context.registerTool({
      name: tool[0],
      description: tool[1],
      inputSchema: { type: 'object', properties: {} },
      annotations: { readOnlyHint: true },
      execute: function () { return call(tool[0]); }
    });
  });
})();
