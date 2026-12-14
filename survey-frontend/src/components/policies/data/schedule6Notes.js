export const schedule6DefaultNotes = [
  'अपाङ्ग मैत्री तीन पाङ्ग्रे मोटरसाइकलको हकमा माथि (अ) र (आ) को जम्मा रकममा २५% छुट दिई हिसाब गर्नु पर्नेछ ।',
  'मोटरसाइकल चलाइरहेको व्यक्ति (चालक) तथा पछाडि बसेको यात्री (Pillion Rider) गरी दुर्घटनाको दुर्घटना बीमा प्रति व्यक्ति बीमाङ्क रु. ५,००,००० (पाँच लाख) को लागि लाग्ने बीमाशुल्कको तेस्रो पक्ष बीमा शुल्कमा नै समावेश (Inbuilt) भएको छ ।',
]

export const schedule6NoteMarkers = ['क', 'ख', 'ग', 'घ', 'ङ', 'च', 'छ', 'ज', 'झ', 'ञ']

export const schedule6NotesForDisplay = notes => {
  if (Array.isArray(notes)) return notes
  if (typeof notes === 'string' && notes.trim()) return notes.split(/\r?\n/).filter(Boolean)
  return schedule6DefaultNotes
}

export const schedule6NoteMarker = index => schedule6NoteMarkers[index] || String(index + 1)
