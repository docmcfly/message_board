/*
 *
 * This file is part of the "Message board" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 * (c) 2025-2026 C. Gogolin <service@cylancer.net>
 *
 */

// The editor (TinyMCE, self-hosted). Images are scaled down in the browser and stored inside the message.
(function () {
	const field = document.querySelector('.tx-messageboard textarea#text')
	if (!field || !window.tinymce) {
		return
	}
	const editorScript = document.querySelector('script[src*="tinymce.min.js"]')
	const baseUrl = editorScript ? editorScript.src.split('?')[0].replace(/\/[^\/]*$/, '') : undefined
	const language = (document.documentElement.lang || '').toLowerCase().startsWith('de') ? 'de' : undefined
	const maxWidth = parseInt(field.dataset.maximagewidth, 10) || 1024
	const imageTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp']

	// Every image is drawn anew: this limits the width and removes metadata like the GPS position.
	async function scale(file) {
		const url = URL.createObjectURL(file)
		try {
			const image = new Image()
			image.src = url
			await image.decode()
			const factor = Math.min(1, maxWidth / image.naturalWidth)
			const canvas = document.createElement('canvas')
			canvas.width = Math.max(1, Math.round(image.naturalWidth * factor))
			canvas.height = Math.max(1, Math.round(image.naturalHeight * factor))
			canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height)
			const type = file.type === 'image/png' ? 'image/png' : 'image/jpeg'
			return { src: canvas.toDataURL(type, 0.85), width: canvas.width, height: canvas.height }
		} finally {
			URL.revokeObjectURL(url)
		}
	}

	async function insertImages(editor, files) {
		for (const file of files) {
			try {
				const image = await scale(file)
				editor.insertContent(editor.dom.createHTML('img', { ...image, alt: '' }))
			} catch (error) {
				console.error('cy_messageboard: the image cannot be read', error)
			}
		}
	}

	// Pasted and dropped image files are handled here, so that they are scaled as well.
	function handleFiles(editor, event, transfer) {
		const files = Array.from(transfer ? transfer.files : []).filter(file => imageTypes.includes(file.type))
		if (files.length) {
			event.preventDefault()
			event.stopImmediatePropagation()
			insertImages(editor, files)
		}
	}

	window.tinymce.init({
		target: field,
		license_key: 'gpl',
		base_url: baseUrl,
		suffix: '.min',
		language: language,
		language_url: language && baseUrl ? baseUrl + '/langs/' + language + '.js' : undefined,
		promotion: false,
		menubar: false,
		height: 360,
		toolbar_mode: 'wrap',
		plugins: 'autolink link lists table',
		toolbar: 'undo redo | bold italic underline strikethrough | bullist numlist | link messageimage table | removeformat',
		contextmenu: 'link table',
		automatic_uploads: false,
		paste_data_images: false,
		convert_urls: false,
		entity_encoding: 'raw',
		link_assume_external_targets: 'https',
		content_style: 'img { max-width: 100%; height: auto; }',
		setup: editor => {
			editor.ui.registry.addButton('messageimage', {
				icon: 'image',
				tooltip: field.dataset.imagelabel || 'Insert image',
				onAction: () => {
					const input = document.createElement('input')
					input.type = 'file'
					input.accept = imageTypes.join(',')
					input.multiple = true
					input.addEventListener('change', () => insertImages(editor, Array.from(input.files)))
					input.click()
				}
			})
			editor.on('init', () => {
				const body = editor.getBody()
				body.addEventListener('paste', event => handleFiles(editor, event, event.clipboardData), true)
				body.addEventListener('drop', event => handleFiles(editor, event, event.dataTransfer), true)
			})
		}
	})
})()
