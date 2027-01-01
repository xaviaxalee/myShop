<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

class AdsManager {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    // Get active carousel ads for a specific page
    public function getCarouselAds($page = 'home') {
        try {
            $stmt = $this->db->prepare("
                SELECT * FROM ads 
                WHERE type = 'carousel' 
                AND status = 'active' 
                AND (page = :page OR page = 'all')
                ORDER BY display_order ASC, created_at DESC
            ");
            $stmt->execute([':page' => $page]);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            error_log("Error fetching carousel ads: " . $e->getMessage());
            return [];
        }
    }
    
    // Get popup ads for a specific page
    public function getPopupAds($page = 'home') {
        try {
            $stmt = $this->db->prepare("
                SELECT * FROM ads 
                WHERE type = 'popup' 
                AND status = 'active' 
                AND (page = :page OR page = 'all')
                ORDER BY display_order ASC, created_at DESC
                LIMIT 1
            ");
            $stmt->execute([':page' => $page]);
            return $stmt->fetch();
        } catch (Exception $e) {
            error_log("Error fetching popup ads: " . $e->getMessage());
            return null;
        }
    }
    
    // Get all ads for admin
    public function getAllAds() {
        try {
            $stmt = $this->db->query("SELECT * FROM ads ORDER BY created_at DESC");
            return $stmt->fetchAll();
        } catch (Exception $e) {
            error_log("Error fetching all ads: " . $e->getMessage());
            return [];
        }
    }
    
    // Get single ad
    public function getAd($id) {
        try {
            $stmt = $this->db->prepare("SELECT * FROM ads WHERE id = :id");
            $stmt->execute([':id' => $id]);
            return $stmt->fetch();
        } catch (Exception $e) {
            error_log("Error fetching ad: " . $e->getMessage());
            return null;
        }
    }
    
    // Create new ad
    public function createAd($data, $file) {
        try {
            // Handle image upload
            $imageName = $this->uploadAdImage($file);
            
            if (!$imageName) {
                throw new Exception('Failed to upload ad image');
            }
            
            $stmt = $this->db->prepare("
                INSERT INTO ads (title, image, link, type, page, status, display_order) 
                VALUES (:title, :image, :link, :type, :page, :status, :display_order)
            ");
            
            $stmt->execute([
                ':title' => Security::sanitize($data['title'] ?? ''),
                ':image' => $imageName,
                ':link' => (preg_match('~^(https?://|(?![a-z][a-z0-9+.-]*:|//))~i', trim($data['link'] ?? '')) ? trim($data['link']) : ''),
                ':type' => Security::sanitize($data['type']),
                ':page' => Security::sanitize($data['page']),
                ':status' => Security::sanitize($data['status'] ?? 'active'),
                ':display_order' => intval($data['display_order'] ?? 0)
            ]);
            
            return $this->db->lastInsertId();
        } catch (Exception $e) {
            error_log("Error creating ad: " . $e->getMessage());
            throw $e;
        }
    }
    
    // Update ad
    public function updateAd($id, $data, $file = null) {
        try {
            $updateFields = [];
            $params = [':id' => $id];
            
            // If new image uploaded
            if ($file && $file['error'] === UPLOAD_ERR_OK) {
                $imageName = $this->uploadAdImage($file);
                
                if ($imageName) {
                    // Delete old image
                    $oldAd = $this->getAd($id);
                    if ($oldAd && $oldAd['image']) {
                        $this->deleteImage($oldAd['image']);
                    }
                    
                    $updateFields[] = "image = :image";
                    $params[':image'] = $imageName;
                }
            }
            
            $updateFields = array_merge($updateFields, [
                "title = :title",
                "link = :link",
                "type = :type",
                "page = :page",
                "status = :status",
                "display_order = :display_order"
            ]);
            
            $params[':title'] = Security::sanitize($data['title'] ?? '');
            $params[':link'] = (preg_match('~^(https?://|(?![a-z][a-z0-9+.-]*:|//))~i', trim($data['link'] ?? '')) ? trim($data['link']) : '');
            $params[':type'] = Security::sanitize($data['type']);
            $params[':page'] = Security::sanitize($data['page']);
            $params[':status'] = Security::sanitize($data['status']);
            $params[':display_order'] = intval($data['display_order'] ?? 0);
            
            $sql = "UPDATE ads SET " . implode(', ', $updateFields) . " WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            
            return true;
        } catch (Exception $e) {
            error_log("Error updating ad: " . $e->getMessage());
            throw $e;
        }
    }
    
    // Delete ad
    public function deleteAd($id) {
        try {
            // Get ad to delete image
            $ad = $this->getAd($id);
            
            if ($ad && $ad['image']) {
                $this->deleteImage($ad['image']);
            }
            
            $stmt = $this->db->prepare("DELETE FROM ads WHERE id = :id");
            $stmt->execute([':id' => $id]);
            
            return true;
        } catch (Exception $e) {
            error_log("Error deleting ad: " . $e->getMessage());
            throw $e;
        }
    }
    
    // Toggle ad status
    public function toggleStatus($id) {
        try {
            $stmt = $this->db->prepare("
                UPDATE ads 
                SET status = CASE WHEN status = 'active' THEN 'inactive' ELSE 'active' END 
                WHERE id = :id
            ");
            $stmt->execute([':id' => $id]);
            return true;
        } catch (Exception $e) {
            error_log("Error toggling ad status: " . $e->getMessage());
            return false;
        }
    }
    
    // Upload ad image
    private function uploadAdImage($file) {
        $uploadDir = __DIR__ . '/../assets/uploads/ads/';
        
        // Create directory if not exists
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        return saveImage($file, $uploadDir, 'ad');
    }
    
    // Delete image file
    private function deleteImage($filename) {
        $filePath = __DIR__ . '/../assets/uploads/ads/' . $filename;
        
        if (file_exists($filePath)) {
            unlink($filePath);
        }
    }
}