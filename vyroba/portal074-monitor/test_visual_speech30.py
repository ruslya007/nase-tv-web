import unittest
from visual_speech30 import spoken_text, boundaries, sentences

class SpeechTests(unittest.TestCase):
    def test_matches_voice(self):
        self.assertEqual(spoken_text({"title":"Dakar","text":"Kamion dojel."}),"Dakar. Kamion dojel.")
        self.assertEqual(spoken_text({"title":"Dakar","text":"Dakar. Kamion dojel."}),"Dakar. Kamion dojel.")
        self.assertEqual(spoken_text({"title":"Dakar","text":"Kamion dojel.","voiceover":"Zdravíme z Dakaru."}),"Zdravíme z Dakaru.")
    def test_tts_sentence_alignment(self):
        speech="Dakar. Kamion dojel. Posádka pokračuje."
        self.assertEqual(len(sentences(speech)),3)
        self.assertEqual(boundaries([.35,3.8,7.2],speech,10.1),[0,3.8,7.2,10.1])
        self.assertEqual(boundaries([0,3,7,10],speech,10),[0,3,7,10])
    def test_count_mismatch(self):
        with self.assertRaisesRegex(ValueError,"Sentence count"):
            boundaries([.35,4],"První. Druhá. Třetí.",10)
