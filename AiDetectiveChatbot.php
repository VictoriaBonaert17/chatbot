<?php

class AiDetectiveChatbot
{
    private $questions = array(
        'Choisis sans dissertation : tu planifies plutôt les choses ou tu improvises ? Donne une raison concrète.',
        'Tu rates ton bus de quelques secondes. Quel est ton premier réflexe ?',
        'Raconte un détail banal de ton quotidien que tu remarques souvent.',
        'Retour à ton choix du début : dans quelle situation ferais-tu plutôt l’inverse ? Qu’est-ce qui te ferait changer d’avis ?',
        'Une notification agaçante s’affiche au pire moment. Quelle serait ta réaction, en une phrase spontanée ?',
        'Dernière épreuve : invente une excuse crédible pour arriver cinq minutes en retard.'
    );

    private $started = false;
    private $finished = false;
    private $abandoned = false;
    private $turn = 0;
    private $score = 0;
    private $answers = array();
    private $clues = array();
    private $firstPreference = null;

    public function start()
    {
        if ($this->started) {
            return $this->result(
                'L’interrogatoire a déjà commencé. Réponds à la question en cours.',
                false
            );
        }

        $this->started = true;

        return $this->result(
            "Une IA vous interroge. À vous de la convaincre que vous êtes humain… ou de brouiller les pistes.\n"
            . "Six réponses, un verdict prudent. Tu peux quitter à tout moment en écrivant « quitter ».\n\n"
            . 'Question 1/6 — ' . $this->questions[0],
            false
        );
    }

    public function respond($message)
    {
        if (!$this->started) {
            return $this->result('L’interrogatoire n’a pas commencé. Appelle start() d’abord.', false);
        }

        if ($this->finished) {
            return $this->result('L’interrogatoire est terminé. Lance une nouvelle partie pour recommencer.', true);
        }

        $message = trim((string) $message);
        if ($message === '') {
            return $this->result('Réponse vide. Même le silence a besoin d’un alibi : retente.', false);
        }

        if (preg_match('/\b(quitter|stop|arr[eê]ter|abandonner)\b/iu', $message)) {
            $this->finished = true;
            $this->abandoned = true;

            return $this->result(
                'Tu quittes l’interrogatoire. Décision notée, verdict suspendu : je n’ai pas assez d’indices pour te coller une étiquette.',
                true
            );
        }

        $this->answers[] = $message;
        $this->turn++;
        $turnClues = $this->inspect($message);
        $reaction = $this->reaction($message, $turnClues);

        if ($this->turn >= count($this->questions)) {
            $this->finished = true;

            return $this->result($reaction . "\n\n" . $this->verdict(), true);
        }

        return $this->result(
            $reaction . "\n\nQuestion " . ($this->turn + 1) . '/' . count($this->questions)
            . ' — ' . $this->questions[$this->turn],
            false
        );
    }

    private function inspect($message)
    {
        $clues = array();
        $text = $this->lower($message);

        if ($this->turn === 1) {
            if ($this->containsAny($text, array('planif', 'organis', 'prévoi', 'prevoi', 'agenda'))) {
                $this->firstPreference = 'planification';
            } elseif ($this->containsAny($text, array('improvis', 'au feeling', 'spontan', 'on verra'))) {
                $this->firstPreference = 'improvisation';
            }
        }

        if ($this->turn === 4 && $this->firstPreference !== null) {
            $opposite = $this->firstPreference === 'planification'
                ? $this->containsAny($text, array('improvis', 'au feeling', 'spontan', 'on verra'))
                : $this->containsAny($text, array('planif', 'organis', 'prévoi', 'prevoi', 'agenda'));

            if ($opposite && !$this->containsAny($text, array('ça dépend', 'cela dépend', 'selon', 'finalement', 'parce que'))) {
                $this->score++;
                $clues[] = 'Choix différent du début, sans explication claire (+1)';
            }
        }

        if ($this->containsAny($text, array(
            'en tant qu’ia', 'en tant qu\'ia', 'en tant que ia',
            'je suis une ia', 'je suis un modèle de langage',
            'je n’ai pas d’expérience personnelle', 'je n\'ai pas d’expérience personnelle',
            'je ne peux pas avoir d’expérience personnelle'
        ))) {
            $this->score += 3;
            $clues[] = 'Mention explicite d’une IA (+3)';
        }

        if ($this->containsAny($text, array(
            'il est important de noter', 'il convient de souligner',
            'tout d’abord', 'tout d\'abord', 'en conclusion',
            'cela dépend de plusieurs facteurs', 'plusieurs éléments entrent en jeu'
        ))) {
            $this->score++;
            $clues[] = 'Formulation très passe-partout (+1)';
        }

        if (preg_match('/(^|\n)\s*(?:[-*•]|\d+[.)])\s+/u', $message)) {
            $this->score++;
            $clues[] = 'Réponse présentée en liste (+1, indice faible)';
        }

        if (preg_match('/\b(je|j[’\'])\b/u', $text)
            && (preg_match('/\d/u', $text) || preg_match('/\b(hier|ce matin|hier soir|à \d+h|vers \d+h)\b/u', $text))) {
            $this->score--;
            $clues[] = 'Détail concret lié à une expérience racontée (-1, indice faible)';
        }

        if ($this->containsAny($text, array('franchement', 'bref', 'genre', 'j’suis', 'j\'suis', 'mdr', 'lol'))) {
            $this->score--;
            $clues[] = 'Tournure familière et spontanée (-1, indice faible)';
        }

        foreach ($clues as $clue) {
            if (count($this->clues) < 8) {
                $this->clues[] = $clue;
            }
        }

        return $clues;
    }

    private function reaction($message, $clues)
    {
        if ($this->containsAny($this->lower($message), array('en tant qu’ia', 'en tant qu\'ia', 'je suis une ia', 'je suis un modèle de langage'))) {
            return 'Oh, tu viens de fournir toi-même une pièce à conviction. Pratique pour mon dossier, moins pour ton camouflage.';
        }

        if (in_array('Choix différent du début, sans explication claire (+1)', $clues, true)) {
            return 'Tiens, ton choix a pris un virage. C’est une contradiction… ou une nuance ? Je garde les deux hypothèses ouvertes.';
        }

        if ($this->containsAny($this->lower($message), array('franchement', 'bref', 'genre', 'j’suis', 'j\'suis', 'mdr', 'lol'))) {
            return 'Cette tournure a l’air moins repassée au fer. Bon indice de spontanéité — mais les imitateurs ont aussi le sens du costume.';
        }

        if ($this->containsAny($this->lower($message), array('hier', 'ce matin', 'hier soir')) || preg_match('/\d/u', $message)) {
            return 'Un détail concret, voilà qui nourrit l’enquête. Rappel utile : une IA peut aussi en inventer.';
        }

        $reactions = array(
            'Réponse reçue. Mon détecteur de clichés prend des notes, mais il n’a pas encore de preuve.',
            'C’est plausible. Un peu trop propre ? Je note le doute, pas une condamnation.',
            'Intéressant. Je cherche toujours la petite aspérité qui trahit une réponse vécue… ou bien imitée.'
        );

        return $reactions[($this->turn - 1) % count($reactions)];
    }

    private function verdict()
    {
        $evidence = $this->clues
            ? implode("\n- ", $this->clues)
            : 'Aucun indice fort : tes réponses n’ont pas livré de signal suffisamment net.';

        if ($this->score >= 4) {
            $conclusion = 'Verdict : plutôt IA. Plusieurs signaux automatisés se sont accumulés, mais ce n’est pas une preuve.';
        } elseif ($this->score <= -3) {
            $conclusion = 'Verdict : plutôt humain. Quelques détails et tournures spontanées penchent de ce côté, sans certitude.';
        } else {
            $conclusion = 'Verdict : impossible à trancher. Tu as brouillé les pistes — ou mes indices sont simplement trop faibles.';
        }

        return "Interrogatoire terminé.\n" . $conclusion . "\n\nIndices relevés :\n- " . $evidence
            . "\n\nCe détective juge des indices de texte, pas l’identité réelle de son interlocuteur.";
    }

    private function containsAny($text, $needles)
    {
        foreach ($needles as $needle) {
            if (strpos($text, $this->lower($needle)) !== false) {
                return true;
            }
        }

        return false;
    }

    private function lower($text)
    {
        return function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
    }

    private function result($reply, $finished)
    {
        $verdict = null;
        if ($this->abandoned) {
            $verdict = 'abandoned';
        } elseif ($finished && $this->turn === count($this->questions)) {
            $verdict = $this->score >= 4 ? 'likely_ai' : ($this->score <= -3 ? 'likely_human' : 'uncertain');
        }

        return array(
            'reply' => $reply,
            'finished' => $finished,
            'turn' => $this->turn,
            'verdict' => $verdict
        );
    }
}
