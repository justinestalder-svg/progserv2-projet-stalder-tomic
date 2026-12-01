<?php

namespace Genres;

use Database;

class GenreMusicalManager implements GenreMusicalManagerInterface {
    private Database $database;

    public function __construct() {
        $this->database = new Database();
    }



    // Récupérer tous les genres musicaux
    public function getGenresMusicaux(): array {
        $sql = "SELECT * FROM genre_musical ORDER BY libelle";
        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->execute();

        $lignes = $stmt->fetchAll();

        $resultats = [];

        // On transforme chaque ligne de la base en objet
        foreach ($lignes as $ligne) {
            $resultats[] = new GenreMusical(
                (int) $ligne['id_genre'],
                $ligne['libelle']
            );
        }

        return $resultats;
    }


    // Récupérer un genre par son identifiant
    public function getGenreMusicalById(int $id): ?GenreMusical {
        $sql = "SELECT * FROM genre_musical WHERE id_genre = :id";

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        $stmt->execute();

        $ligne = $stmt->fetch();

        if ($ligne) {
            return new GenreMusical(
                (int) $ligne['id_genre'],
                $ligne['libelle']
            );
        }

        return null;
    }

    // Ajouter un genre musical
    public function addGenreMusical(GenreMusical $genre): int {
        $sql = "INSERT INTO genre_musical (libelle) VALUES (:libelle)";

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->bindValue(':libelle', $genre->getLibelle());
        $stmt->execute();

        return (int) $this->database->getPdo()->lastInsertId();
    }

    // Modifier un genre musical
    public function updateGenreMusical(GenreMusical $genre): bool {
        $sql = "UPDATE genre_musical SET libelle = :libelle WHERE id_genre = :id";

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->bindValue(':libelle', $genre->getLibelle());
        $stmt->bindValue(':id', $genre->getId(), \PDO::PARAM_INT);

        return $stmt->execute();
    }

    // Supprimer un genre musical
    public function removeGenreMusical(int $id): bool {
        $sql = "DELETE FROM genre_musical WHERE id_genre = :id";

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);

        return $stmt->execute();
    }
}
